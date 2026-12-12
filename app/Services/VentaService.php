<?php

declare(strict_types=1);

namespace App\Services;

use App\Exceptions\DomainException;
use App\Exceptions\PagoInsuficienteException;
use App\Exceptions\SerieNoDisponibleException;
use App\Exceptions\StockInsuficienteException;
use App\Models\AutorizacionDescuento;
use App\Models\Cliente;
use App\Models\DetalleVenta;
use App\Models\Devolucion;
use App\Models\Ingreso;
use App\Models\LogAuditoria;
use App\Models\NumeroSerie;
use App\Models\Pago;
use App\Models\Producto;
use App\Models\Punto;
use App\Models\Venta;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;

/**
 * Servicio de confirmación de ventas.
 *
 * ⚠️ CRÍTICO (Riesgo R-VD): toda confirmación debe cumplir los 6 requerimientos:
 *   R-VD-RF-01: DB::transaction único para toda la operación
 *   R-VD-RF-02: lockForUpdate ordenado por producto_id
 *   R-VD-RF-03: validación de stock bajo el mismo lock
 *   R-VD-RF-04: excepciones de dominio → 409/422 (nunca 500)
 *   R-VD-RF-06: idempotencia por operacion_id
 *   R-VD-RF-07: validación del número de serie dentro de la transacción
 *
 * Tablas canónicas del schema:
 *   - ventas (con operacion_id)
 *   - detalle_ventas (no "venta_detalle")
 *   - pagos (no "venta_pagos"), metodo en Efectivo/Tarjeta/Transferencia/QR/Otro
 */
class VentaService
{
    public function __construct(
        private readonly NumeroSerieService $numerosSerie,
        private readonly InventoryService $inventario,
        private readonly DescuentoService $descuento,
        private readonly NotificacionPedidoService $notificaciones,
        private readonly EnvioService $envios,
        private readonly CuponService $cupones,
    ) {}

    /**
     * Confirma una venta de forma atómica e idempotente.
     *
     * El descuento llega como porcentaje (`descuento_porcentaje`): el monto del
     * descuento y el total se recalculan acá con los precios de la base.
     *
     * `meta['rol_descuento']`: si llega el rol del autenticado, el límite de
     * descuento del rol se valida DENTRO de la transacción, con el mismo
     * subtotal y el mismo monto que producen el total (cierra el TOCTOU del
     * precio). Si es null no se valida límite: es un caller interno de
     * confianza; el camino HTTP siempre pasa el rol del autenticado.
     *
     * `meta['autorizacion_id']` (5.11.5): autorización pendiente de un admin. Solo
     * se consume cuando el descuento excede el límite del rol; dentro del límite
     * se ignora, igual que un descuento de 0 %.
     *
     * @param  array<int, array{producto_id:int, cantidad:int, numero_serie_id?:?int, ubicacion_id?:?int}>  $items
     * @param  array<int, array{metodo:'Efectivo'|'Tarjeta'|'Transferencia'|'QR'|'Otro', monto:float, referencia?:?string}>  $pagos
     * @param  array{cliente_id?:?int, vendedor_id:int, operacion_id?:string, descuento_porcentaje?:float|int|string, autorizado_por?:?int, autorizacion_id?:?int, rol_descuento?:?string}  $meta
     *
     * @throws StockInsuficienteException
     * @throws SerieNoDisponibleException
     * @throws PagoInsuficienteException
     * @throws DomainException
     */
    public function confirmar(array $items, array $pagos, array $meta): Venta
    {
        // R-VD-RF-06: idempotencia fuera de la transacción (early return).
        $operacionId = (string) ($meta['operacion_id'] ?? '');

        if ($operacionId !== '') {
            $existente = Venta::where('operacion_id', $operacionId)->first();

            if ($existente !== null) {
                return $existente->load(['detalles', 'pagos']);
            }
        }

        $this->validarEntrada($items, $pagos);

        try {
            // R-VD-RF-01: una única transacción para toda la operación.
            return DB::transaction(function () use ($items, $pagos, $meta, $operacionId) {
                // R-VD-RF-02: bloqueo pesimista en orden estable por producto_id
                // para que dos ventas concurrentes no se bloqueen en cruz.
                $productos = $this->bloquearProductos($items);

                $cantidades = $this->cantidadesPorProducto($items);

                // R-VD-RF-03: la validación ocurre bajo el mismo lock que la escritura.
                foreach ($cantidades as $productoId => $cantidad) {
                    $producto = $productos[$productoId];

                    if ($producto->stock < $cantidad) {
                        throw new StockInsuficienteException(
                            "Stock insuficiente para {$producto->nombre}. "
                            ."Disponible: {$producto->stock}, solicitado: {$cantidad}."
                        );
                    }
                }

                // 5.6.7: si el producto exige número de serie, la línea no puede
                // venderse sin uno. Se valida bajo el mismo lock que el stock.
                foreach ($items as $item) {
                    $producto = $productos[$item['producto_id']];

                    if ($producto->maneja_numero_serie && empty($item['numero_serie_id'])) {
                        throw new DomainException(
                            "El producto {$producto->nombre} requiere número de serie."
                        );
                    }
                }

                // El descuento llega como porcentaje (nunca como monto): así el
                // cliente no puede alterar la base de cálculo.
                $porcentaje = round((float) ($meta['descuento_porcentaje'] ?? 0), 2);
                $subtotal = $this->calcularTotal($items, $productos);

                // Defensa en profundidad: el controller valida 0..100, pero el
                // servicio es público y un caller directo no debe poder inflar el total.
                if ($porcentaje < 0 || $porcentaje > 100) {
                    throw new DomainException('El descuento debe estar entre 0 y 100 %.');
                }

                $descuento = round($subtotal * $porcentaje / 100, 2);

                // D1: el límite del rol se valida acá adentro, con el MISMO $subtotal
                // y el MISMO $descuento que producen $total. Antes el controller
                // validaba con un subtotal leído fuera de la transacción, así que un
                // cambio de precio en el medio dejaba validar con una base y aplicar
                // con otra (TOCTOU).
                $rolDescuento = $meta['rol_descuento'] ?? null;
                $autorizacion = null;

                if ($porcentaje > 0
                    && $rolDescuento !== null
                    && ! $this->descuento->validar($rolDescuento, $descuento, $subtotal)) {
                    $autorizacionId = $meta['autorizacion_id'] ?? null;

                    if ($autorizacionId === null) {
                        throw new DomainException(sprintf(
                            'El descuento de %s %% supera el máximo permitido para tu rol. '
                            .'Requiere autorización de administrador.',
                            rtrim(rtrim(number_format($porcentaje, 2, '.', ''), '0'), '.')
                        ));
                    }

                    // 5.11.5: el admin autorizó ESTE porcentaje y ESTE monto para
                    // ESTA operación. Todo se verifica bajo lock porque dos cajas
                    // podrían intentar consumir la misma autorización.
                    $autorizacion = $this->resolverAutorizacion(
                        (int) $autorizacionId,
                        $porcentaje,
                        $descuento,
                        $operacionId
                    );
                }

                $total = round(max($subtotal - $descuento, 0), 2);

                // R-VD-RF-04: falla de negocio, nunca 500.
                // Se acepta pago de más: `suma(pagos) >= total` es válido porque en
                // efectivo puede haber vuelto. Solo se rechaza cuando falta dinero.
                $totalPagado = round(array_sum(array_map(
                    static fn (array $pago): float => (float) $pago['monto'],
                    $pagos
                )), 2);

                if ($totalPagado + 0.001 < $total) {
                    throw new PagoInsuficienteException(
                        'El monto pagado no cubre el total de la venta. '
                        ."Total: {$total}, pagado: {$totalPagado}."
                    );
                }

                // R-VD-RF-07: los números de serie se validan dentro de la transacción.
                $series = $this->validarSeries($items);

                $venta = Venta::create([
                    'operacion_id' => $operacionId !== '' ? $operacionId : null,
                    'fecha' => now(),
                    'user_id' => $meta['vendedor_id'],
                    'cliente_id' => $meta['cliente_id'] ?? null,
                    'total' => $total,
                    'descuento' => $descuento,
                    'descuento_porcentaje' => $porcentaje,
                    'autorizado_por' => $autorizacion !== null
                        ? $autorizacion->admin_id
                        : ($meta['autorizado_por'] ?? null),
                    'estado' => 'Pagado',
                ]);

                // 5.13.9: el ingreso económico nace con la venta y en la misma
                // transacción, para que no exista venta cobrada sin asiento.
                Ingreso::create([
                    'venta_id' => $venta->id,
                    'user_id' => $meta['vendedor_id'],
                    'monto' => $total,
                    'tipo' => 'venta',
                    'fecha' => now(),
                ]);

                // La autorización se consume en la misma transacción: un reintento
                // con la misma operación devuelve esta venta (idempotencia) y otra
                // operación ya no puede reutilizarla.
                if ($autorizacion !== null) {
                    $autorizacion->update(['venta_id' => $venta->id]);
                }

                foreach ($items as $item) {
                    $producto = $productos[$item['producto_id']];

                    DetalleVenta::create([
                        'venta_id' => $venta->id,
                        'producto_id' => $producto->id,
                        'numero_serie_id' => $item['numero_serie_id'] ?? null,
                        'cantidad' => $item['cantidad'],
                        'precio_unitario' => $producto->precio_unitario,
                        // 6.4.4: costo histórico para utilidad neta. El campo del
                        // producto se llama `costo` (no `precio_costo`).
                        'precio_costo' => $producto->costo ?? null,
                    ]);
                }

                foreach ($pagos as $pago) {
                    Pago::create([
                        'venta_id' => $venta->id,
                        'monto' => $pago['monto'],
                        'metodo' => $pago['metodo'],
                        'estado' => 'Completado',
                        'referencia' => $pago['referencia'] ?? null,
                    ]);
                }

                // El stock se descuenta después de persistir la venta para que el
                // motivo del movimiento pueda referenciar el comprobante.
                foreach ($items as $item) {
                    $this->inventario->ajustarStock(
                        $productos[$item['producto_id']],
                        -(int) $item['cantidad'],
                        'venta',
                        "Venta #{$venta->id}",
                        $item['ubicacion_id'] ?? null,
                        $meta['vendedor_id']
                    );
                }

                foreach ($series as $serie) {
                    $serie->update([
                        'estado' => 'vendido',
                        'venta_id' => $venta->id,
                        'cliente_id' => $meta['cliente_id'] ?? null,
                        'fecha_venta' => now(),
                    ]);
                }

                // HU-2.4b: acumulación de puntos del cliente (1 por cada
                // `puntos.bs_por_punto` bolivianos). La devolución los revierte
                // en la misma proporción.
                if (! empty($meta['cliente_id'])) {
                    $porBs = max(1, (int) config('puntos.bs_por_punto', 10));
                    $puntosGanados = (int) floor($total / $porBs);

                    if ($puntosGanados > 0) {
                        Punto::create([
                            'cliente_id' => $meta['cliente_id'],
                            'venta_id' => $venta->id,
                            'user_id' => $meta['vendedor_id'],
                            'tipo' => 'acumulado',
                            'puntos' => $puntosGanados,
                            'concepto' => "Venta #{$venta->id}",
                        ]);
                    }
                }

                LogAuditoria::create([
                    'user_id' => $meta['vendedor_id'],
                    'accion' => 'crear_venta',
                    'modelo' => Venta::class,
                    'modelo_id' => $venta->id,
                    'datos_anteriores' => null,
                    'datos_nuevos' => [
                        'total' => $total,
                        'descuento' => $descuento,
                        'descuento_porcentaje' => $porcentaje,
                        'operacion_id' => $operacionId !== '' ? $operacionId : null,
                        'cliente_id' => $meta['cliente_id'] ?? null,
                        'items' => count($items),
                        'pagos' => count($pagos),
                    ],
                    'ip' => request()->ip(),
                    'user_agent' => request()->userAgent(),
                ]);

                return $venta->load(['detalles', 'pagos']);
            });
        } catch (UniqueConstraintViolationException $e) {
            // La carrera entre el guard y el INSERT la resuelve el UNIQUE de la
            // DB; acá se traduce a idempotencia en vez de 500.
            if ($operacionId !== '') {
                $existente = Venta::where('operacion_id', $operacionId)->first();

                if ($existente !== null) {
                    return $existente->load(['detalles', 'pagos']);
                }
            }

            throw $e;
        }
    }

    /**
     * Crea un pedido del catálogo público en estado `Pendiente` (origen web).
     *
     * No exige pago al crearse: el cobro llega después, en línea o al entregar, así
     * que no se crea Pago ni Ingreso. La reserva de stock sí es inmediata, para no
     * vender dos veces la misma unidad; los precios y el total salen de la base,
     * nunca del cliente. El canal web no aplica descuento por rol (T46): el cupón
     * es el único descuento; el POS aplica descuento por rol y no acepta cupón.
     *
     * @param  array<int, array{producto_id:int, cantidad?:int}>  $items
     * @param  array{nombre:string, nit_ci:string, telefono:string, email:string, direccion?:string}  $cliente
     * @param  array<string, string>  $utm  Atribución UTM capturada en la sesión (HU-S3-07).
     *
     * @throws StockInsuficienteException
     * @throws DomainException
     */
    public function crearPedidoOnline(
        array $items,
        array $cliente,
        string $operacionId,
        string $tipoEntrega = EnvioService::RETIRO,
        ?string $cuponCodigo = null,
        array $utm = []
    ): Venta {
        if ($items === []) {
            throw new DomainException('El pedido debe incluir al menos un producto.');
        }

        foreach ($items as $item) {
            if ((int) $item['cantidad'] <= 0) {
                throw new DomainException('La cantidad de cada producto debe ser mayor que cero.');
            }
        }

        // Misma idempotencia que `confirmar`: un reintento con el mismo
        // operacion_id devuelve el pedido ya creado.
        if ($operacionId !== '') {
            $existente = Venta::where('operacion_id', $operacionId)->first();

            if ($existente !== null) {
                return $existente->load(['detalles.producto', 'cliente']);
            }
        }

        try {
            return DB::transaction(function () use ($items, $cliente, $operacionId, $tipoEntrega, $cuponCodigo, $utm) {
                $productos = $this->bloquearProductos($items);
                $cantidades = $this->cantidadesPorProducto($items);

                foreach ($cantidades as $productoId => $cantidad) {
                    $producto = $productos[$productoId];

                    if ($producto->stock < $cantidad) {
                        throw new StockInsuficienteException(
                            "Stock insuficiente para {$producto->nombre}. "
                            ."Disponible: {$producto->stock}, solicitado: {$cantidad}."
                        );
                    }
                }

                $subtotal = $this->calcularTotal($items, $productos);

                // T35: el cupón se valida y aplica sobre el subtotal; el uso se
                // consume dentro de esta misma transacción.
                $cupon = null;
                $descuentoCupon = 0.0;

                if ($cuponCodigo !== null && trim($cuponCodigo) !== '') {
                    $calculado = $this->cupones->calcular($cuponCodigo, $subtotal);
                    $cupon = $calculado['cupon'];
                    $descuentoCupon = $calculado['descuento'];
                }

                // T20: el envío se suma al total con la tarifa vigente; retiro
                // en tienda siempre es 0. Un delivery sin tarifa se rechaza acá.
                $costoEnvio = $this->envios->costo(
                    $tipoEntrega,
                    $cliente['direccion'] ?? null,
                    $subtotal
                );
                $total = round($subtotal - $descuentoCupon + $costoEnvio, 2);

                $comprador = $this->resolverCliente($cliente);

                $venta = Venta::create([
                    'operacion_id' => $operacionId !== '' ? $operacionId : null,
                    'fecha' => now(),
                    'user_id' => auth()->id(),
                    'cliente_id' => $comprador?->id,
                    'total' => $total,
                    'descuento' => $descuentoCupon,
                    'descuento_porcentaje' => $subtotal > 0
                        ? round($descuentoCupon / $subtotal * 100, 2)
                        : 0,
                    'cupon_id' => $cupon?->id,
                    'descuento_cupon' => $descuentoCupon,
                    'estado' => 'Pendiente',
                    'origen' => 'web',
                    'tipo_entrega' => $tipoEntrega,
                    'costo_envio' => $costoEnvio,
                    // 48 caracteres: única credencial del correo de confirmación.
                    'token_confirmacion' => bin2hex(random_bytes(24)),
                    // HU-S3-07: atribución del pedido web.
                    'utm_source' => $utm['utm_source'] ?? null,
                    'utm_medium' => $utm['utm_medium'] ?? null,
                    'utm_campaign' => $utm['utm_campaign'] ?? null,
                    'utm_term' => $utm['utm_term'] ?? null,
                    'utm_content' => $utm['utm_content'] ?? null,
                ]);

                foreach ($items as $item) {
                    $producto = $productos[(int) $item['producto_id']];

                    DetalleVenta::create([
                        'venta_id' => $venta->id,
                        'producto_id' => $producto->id,
                        'cantidad' => (int) $item['cantidad'],
                        'precio_unitario' => $producto->precio_unitario,
                        'precio_costo' => $producto->costo ?? null,
                    ]);
                }

                if ($cupon !== null) {
                    // Solo se gasta el uso si la venta se persistió.
                    $this->cupones->consumir($cupon);
                }

                // Reserva: se descuenta después de persistir la venta para que
                // el motivo del movimiento referencie el pedido.
                foreach ($items as $item) {
                    $this->inventario->ajustarStock(
                        $productos[(int) $item['producto_id']],
                        -(int) $item['cantidad'],
                        'venta',
                        "Pedido web #{$venta->id}",
                        null,
                        auth()->id()
                    );
                }

                return $venta->load(['detalles.producto', 'cliente']);
            });
        } catch (UniqueConstraintViolationException $e) {
            if ($operacionId !== '') {
                $existente = Venta::where('operacion_id', $operacionId)->first();

                if ($existente !== null) {
                    return $existente->load(['detalles.producto', 'cliente']);
                }
            }

            throw $e;
        }
    }

    /**
     * Anula una venta cobrada: pasa a `Cancelada` y reingresa todo su stock.
     *
     * Solo aplica a ventas en `Pagado` sin devoluciones: si ya hubo devoluciones,
     * esas unidades volvieron por el flujo de devoluciones y reingresarlas otra
     * vez inflaría el inventario.
     *
     * @throws DomainException
     */
    public function anular(Venta $venta, ?int $userId = null): Venta
    {
        return DB::transaction(function () use ($venta, $userId) {
            $bloqueada = Venta::whereKey($venta->id)->lockForUpdate()->firstOrFail();

            if ($bloqueada->estado !== 'Pagado') {
                throw new DomainException('Solo se puede anular una venta cobrada (Pagado).');
            }

            $tieneDevoluciones = Devolucion::query()
                ->where('venta_id', $bloqueada->id)
                ->where('estado', '!=', 'anulada')
                ->exists();

            if ($tieneDevoluciones) {
                throw new DomainException('La venta tiene devoluciones registradas; usá el flujo de devoluciones.');
            }

            $bloqueada->load('detalles.producto', 'detalles.numeroSerie');

            foreach ($bloqueada->detalles as $detalle) {
                // 5.13.15: la serie vuelve al inventario vendible, igual que en
                // una devolución, para que pueda venderse de nuevo.
                if ($detalle->numeroSerie !== null) {
                    $detalle->numeroSerie->update([
                        'estado' => 'disponible',
                        'venta_id' => null,
                        'fecha_venta' => null,
                        'cliente_id' => null,
                    ]);
                }

                if ($detalle->producto === null) {
                    continue;
                }

                $this->inventario->ajustarStock(
                    $detalle->producto,
                    (int) $detalle->cantidad,
                    'devolucion',
                    "Anulación Venta #{$bloqueada->id}",
                    null,
                    $userId
                );
            }

            // 5.13.15: el asiento original queda intacto como historial y se
            // agrega su contrapartida negativa, así los reportes netean a cero.
            $ingreso = Ingreso::query()
                ->where('venta_id', $bloqueada->id)
                ->where('tipo', '!=', 'anulacion')
                ->where('monto', '>', 0)
                ->first();

            if ($ingreso !== null) {
                Ingreso::create([
                    'venta_id' => $bloqueada->id,
                    'user_id' => $userId ?? (int) $ingreso->user_id,
                    'monto' => -1 * (float) $ingreso->monto,
                    'fecha' => now(),
                    'tipo' => 'anulacion',
                ]);
            }

            $bloqueada->update(['estado' => 'Cancelada']);

            return $bloqueada->fresh(['detalles.producto', 'cliente']);
        });
    }

    /**
     * Marca como cobrado un pedido web: pasa a `Pagado` y registra el ingreso.
     *
     * Solo aplica a pedidos web pendientes; el POS sigue cobrando con
     * {@see confirmar()}.
     *
     * @throws DomainException
     */
    public function pagarPedidoWeb(
        Venta $venta,
        ?int $userId = null,
        string $metodo = 'Efectivo',
        ?string $referencia = null
    ): Venta {
        $cobrada = DB::transaction(function () use ($venta, $userId, $metodo, $referencia) {
            $bloqueada = Venta::whereKey($venta->id)->lockForUpdate()->firstOrFail();

            if ($bloqueada->origen !== 'web') {
                throw new DomainException('Solo los pedidos del catálogo web se gestionan acá.');
            }

            if ($bloqueada->estado !== 'Pendiente') {
                throw new DomainException('Solo se puede cobrar un pedido pendiente.');
            }

            $bloqueada->update(['estado' => 'Pagado']);

            // 5.13.9: no existe venta cobrada sin asiento económico.
            Ingreso::firstOrCreate(
                ['venta_id' => $bloqueada->id],
                [
                    'user_id' => $userId ?? auth()->id(),
                    'monto' => $bloqueada->total,
                    'tipo' => 'venta',
                    'fecha' => now(),
                ]
            );

            // T47: el cobro deja también el `Pago` que suman el cierre de caja y
            // los reportes de medios de pago. Una fila por venta (`venta_id`):
            // un doble clic o el webhook reutilizan la fila del checkout.
            $pago = Pago::firstOrNew(['venta_id' => $bloqueada->id]);

            $pago->fill([
                'monto' => $bloqueada->total,
                'metodo' => $pago->exists && filled($pago->metodo) ? $pago->metodo : $metodo,
                'estado' => 'Completado',
            ]);

            if (filled($referencia)) {
                $pago->referencia = $referencia;
            }

            $pago->save();

            return $bloqueada->fresh(['detalles.producto', 'cliente', 'pagos']);
        });

        // Único punto de cobro web: acá se encola el correo con el comprobante
        // (`PagoAprobado` va a la cola). El envío es best-effort y no revierte el
        // pago si el SMTP falla; sin worker corriendo, el correo queda en cola.
        $this->notificaciones->pagoAprobado($cobrada);

        return $cobrada;
    }

    /**
     * Cancela un pedido web pendiente y reingresa el stock reservado.
     *
     * El reingreso usa el mismo punto de mutación que el resto del sistema,
     * así que deja movimiento trazable y dispara las alertas correspondientes.
     *
     * @throws DomainException
     */
    public function cancelarPedidoWeb(
        Venta $venta,
        ?int $userId = null,
        string $motivo = 'El pedido se canceló.'
    ): Venta {
        $cancelado = DB::transaction(function () use ($venta, $userId) {
            $bloqueada = Venta::whereKey($venta->id)->lockForUpdate()->firstOrFail();

            if ($bloqueada->origen !== 'web') {
                throw new DomainException('Solo los pedidos del catálogo web se gestionan acá.');
            }

            if ($bloqueada->estado !== 'Pendiente') {
                throw new DomainException('Solo se puede cancelar un pedido pendiente.');
            }

            $bloqueada->load('detalles.producto');

            foreach ($bloqueada->detalles as $detalle) {
                if ($detalle->producto === null) {
                    continue;
                }

                $this->inventario->ajustarStock(
                    $detalle->producto,
                    (int) $detalle->cantidad,
                    'devolucion',
                    "Cancelación Pedido Web #{$bloqueada->id}",
                    null,
                    $userId
                );
            }

            $bloqueada->update(['estado' => 'Cancelada']);

            return $bloqueada->fresh(['detalles.producto', 'cliente']);
        });

        // Un fallo de correo no revierte la cancelación: el aviso es
        // best-effort y se reporta dentro del notificador (T43).
        $this->notificaciones->pedidoCancelado($cancelado, $motivo);

        return $cancelado;
    }

    /**
     * Reusa el cliente por NIT/CI o email y, si no existe, lo crea con los datos
     * del checkout para no perder el contacto de la entrega.
     *
     * @param  array{nombre?:string, nit_ci?:string, telefono?:string, email?:string, direccion?:string}  $datos
     */
    private function resolverCliente(array $datos): ?Cliente
    {
        $nitCi = trim((string) ($datos['nit_ci'] ?? ''));
        $email = trim((string) ($datos['email'] ?? ''));

        if ($nitCi === '' && $email === '') {
            return null;
        }

        $existente = Cliente::query()
            ->where(function ($query) use ($nitCi, $email) {
                if ($nitCi !== '') {
                    $query->orWhere('nit_ci', $nitCi);
                }

                if ($email !== '') {
                    $query->orWhere('email', $email);
                }
            })
            ->first();

        if ($existente !== null) {
            return $existente;
        }

        return Cliente::create([
            'nombre' => (string) ($datos['nombre'] ?? 'Cliente web'),
            'nit_ci' => $nitCi !== '' ? $nitCi : null,
            'telefono' => $datos['telefono'] ?? null,
            'email' => $email !== '' ? $email : null,
            'direccion' => $datos['direccion'] ?? null,
            'activo' => true,
        ]);
    }

    /**
     * Valida y bloquea la autorización de descuento pendiente (5.11.5).
     *
     * Debe ser de la misma operación, no estar consumida por otra venta y
     * coincidir con el porcentaje y el monto que se van a aplicar. Cualquier
     * desvío es una regla de negocio (422), nunca un 500.
     */
    private function resolverAutorizacion(
        int $autorizacionId,
        float $porcentaje,
        float $descuento,
        string $operacionId
    ): AutorizacionDescuento {
        $autorizacion = AutorizacionDescuento::whereKey($autorizacionId)
            ->lockForUpdate()
            ->first();

        if ($autorizacion === null || ! $autorizacion->estaPendiente()) {
            throw new DomainException(
                'La autorización de descuento no existe o ya fue utilizada. '
                .'Solicitá una nueva autorización de administrador.'
            );
        }

        if ($operacionId === '' || (string) $autorizacion->operacion_id !== $operacionId) {
            throw new DomainException(
                'La autorización de descuento pertenece a otra operación. '
                .'Solicitá una nueva autorización de administrador.'
            );
        }

        // Epsilon de un centavo: el POS calcula el monto en JavaScript y el
        // servicio con los precios de la base; el redondeo no debe rechazar.
        if (abs((float) $autorizacion->descuento_porcentaje - $porcentaje) > 0.01
            || abs((float) $autorizacion->monto_descuento - $descuento) > 0.01) {
            throw new DomainException(
                'La autorización de descuento no coincide con el descuento aplicado. '
                .'Solicitá una nueva autorización de administrador.'
            );
        }

        return $autorizacion;
    }

    /**
     * Bloquea los productos implicados en orden ascendente de id.
     *
     * @param  array<int, array{producto_id:int}>  $items
     * @return array<int, Producto>
     */
    private function bloquearProductos(array $items): array
    {
        $ids = collect($items)
            ->pluck('producto_id')
            ->unique()
            ->sort()
            ->values()
            ->all();

        $productos = [];

        foreach ($ids as $id) {
            $producto = Producto::whereKey($id)->lockForUpdate()->first();

            if ($producto === null) {
                throw new StockInsuficienteException('El producto solicitado no existe.');
            }

            $productos[(int) $id] = $producto;
        }

        return $productos;
    }

    /**
     * Agrupa las cantidades por producto: una venta puede traer dos líneas del
     * mismo producto y el stock debe validarse contra la suma.
     *
     * @param  array<int, array{producto_id:int, cantidad:int}>  $items
     * @return array<int, int>
     */
    private function cantidadesPorProducto(array $items): array
    {
        $cantidades = [];

        foreach ($items as $item) {
            $productoId = (int) $item['producto_id'];
            $cantidades[$productoId] = ($cantidades[$productoId] ?? 0) + (int) $item['cantidad'];
        }

        return $cantidades;
    }

    /**
     * @param  array<int, array{producto_id:int, cantidad:int}>  $items
     * @param  array<int, Producto>  $productos
     */
    private function calcularTotal(array $items, array $productos): float
    {
        $total = 0.0;

        foreach ($items as $item) {
            $precio = (float) $productos[(int) $item['producto_id']]->precio_unitario;
            $total += $precio * (int) $item['cantidad'];
        }

        return round($total, 2);
    }

    /**
     * @param  array<int, array{producto_id:int, numero_serie_id?:?int}>  $items
     * @return array<int, NumeroSerie>
     */
    private function validarSeries(array $items): array
    {
        $series = [];

        foreach ($items as $item) {
            if (empty($item['numero_serie_id'])) {
                continue;
            }

            $series[] = $this->numerosSerie->validarParaVenta(
                (int) $item['numero_serie_id'],
                (int) $item['producto_id']
            );
        }

        return $series;
    }

    /**
     * Restricciones de forma: cantidades y montos estrictamente positivos.
     *
     * @param  array<int, array<string, mixed>>  $items
     * @param  array<int, array<string, mixed>>  $pagos
     */
    private function validarEntrada(array $items, array $pagos): void
    {
        if ($items === []) {
            throw new DomainException('La venta debe incluir al menos un producto.');
        }

        foreach ($items as $item) {
            if ((int) $item['cantidad'] <= 0) {
                throw new DomainException('La cantidad de cada producto debe ser mayor que cero.');
            }
        }

        if ($pagos === []) {
            throw new PagoInsuficienteException('La venta debe registrar al menos un pago.');
        }

        foreach ($pagos as $pago) {
            if ((float) ($pago['monto'] ?? 0) <= 0) {
                throw new PagoInsuficienteException('El monto de cada pago debe ser mayor que cero.');
            }
        }
    }
}
