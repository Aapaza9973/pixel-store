<?php

declare(strict_types=1);

namespace App\Services;

use App\Exceptions\DomainException;
use App\Models\Cotizacion;
use App\Models\CotizacionItem;
use App\Models\Producto;
use App\Models\User;
use App\Models\Venta;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Lógica de negocio de cotizaciones (HU Fase 2.1).
 */
class CotizacionService
{
    public function __construct(private readonly DescuentoService $descuentos) {}

    /**
     * Crea una cotización con sus ítems, calculando totales.
     *
     * @param  array<string, mixed>  $datos
     * @param  array<int, array<string, mixed>>  $items
     */
    public function crear(array $datos, array $items, User $user): Cotizacion
    {
        return DB::transaction(function () use ($datos, $items, $user) {
            $subtotal = collect($items)->sum(
                fn (array $i): float => (float) $i['precio_unitario'] * (int) $i['cantidad']
            );
            $descuento = (float) ($datos['descuento'] ?? 0);
            $validezDias = (int) ($datos['validez_dias'] ?? 4);

            $cotizacion = Cotizacion::create([
                'numero' => $this->generarNumero(),
                'cliente_id' => $datos['cliente_id'] ?? null,
                'user_id' => $user->id,
                'nombre_cliente' => $datos['nombre_cliente'],
                'nit_ci' => $datos['nit_ci'] ?? null,
                'telefono' => $datos['telefono'] ?? null,
                'email' => $datos['email'] ?? null,
                'subtotal' => $subtotal,
                'descuento' => $descuento,
                'total' => max(0, $subtotal - $descuento),
                'validez_dias' => $validezDias,
                'fecha_emision' => now(),
                'fecha_vencimiento' => now()->addDays($validezDias),
                'estado' => 'Vigente',
                'origen' => Cotizacion::ORIGEN_MOSTRADOR,
                // Token desde el inicio: el correo al cliente lleva el enlace
                // para que pueda volver a ver la cotización.
                'token' => Str::random(48),
                'notas' => $datos['notas'] ?? null,
            ]);

            foreach ($items as $item) {
                $cotizacion->items()->create([
                    'producto_id' => $item['producto_id'] ?? null,
                    'nombre' => $item['nombre'],
                    'precio_unitario' => $item['precio_unitario'],
                    'cantidad' => $item['cantidad'],
                ]);
            }

            return $cotizacion;
        });
    }

    /**
     * Crea una solicitud de cotización hecha por un cliente desde el catálogo.
     *
     * Los precios NO vienen del navegador: se leen del producto visible y el
     * total se recalcula acá. Un producto que ya no está en el catálogo
     * invalida toda la solicitud, para no cotizar algo que no se puede vender.
     *
     * @param  array<string, mixed>  $datos
     * @param  array<int, array<string, mixed>>  $items
     *
     * @throws DomainException si un ítem apunta a un producto no disponible
     */
    public function crearSolicitudPublica(array $datos, array $items): Cotizacion
    {
        return DB::transaction(function () use ($datos, $items) {
            $ids = collect($items)
                ->map(fn (array $item): int => (int) $item['producto_id'])
                ->unique()
                ->values();

            $productos = Producto::query()
                ->whereIn('id', $ids)
                ->where('visible_catalogo', true)
                ->get()
                ->keyBy('id');

            $lineas = [];

            foreach ($items as $item) {
                $producto = $productos->get((int) $item['producto_id']);

                if ($producto === null) {
                    throw new DomainException(
                        'Uno de los productos ya no está disponible en el catálogo. Quitalo y volvé a enviar la solicitud.'
                    );
                }

                $lineas[] = [
                    'producto_id' => $producto->id,
                    'nombre' => $producto->nombre,
                    'precio_unitario' => (float) $producto->precio_unitario,
                    'cantidad' => max(1, min(100, (int) $item['cantidad'])),
                ];
            }

            if ($lineas === []) {
                throw new DomainException('La solicitud no tiene productos.');
            }

            $subtotal = collect($lineas)->sum(
                fn (array $linea): float => $linea['precio_unitario'] * $linea['cantidad']
            );

            $validezDias = (int) config('politicas.validez_cotizacion_dias', 7);

            $cotizacion = Cotizacion::create([
                'numero' => $this->generarNumero(),
                'cliente_id' => null,
                'user_id' => null,
                'nombre_cliente' => $datos['nombre'],
                'nit_ci' => $datos['nit_ci'] ?? null,
                'telefono' => $datos['telefono'],
                'email' => $datos['email'] ?? null,
                'subtotal' => $subtotal,
                'descuento' => 0,
                'total' => $subtotal,
                'validez_dias' => $validezDias,
                'fecha_emision' => now(),
                'fecha_vencimiento' => now()->addDays($validezDias),
                'estado' => 'Vigente',
                'origen' => Cotizacion::ORIGEN_WEB,
                'token' => Str::random(48),
                'notas' => $datos['notas'] ?? null,
            ]);

            foreach ($lineas as $linea) {
                $cotizacion->items()->create($linea);
            }

            return $cotizacion;
        });
    }

    /**
     * Genera el PDF de la cotización (binario).
     */
    public function generarPdf(Cotizacion $cotizacion): string
    {
        $cotizacion->load(['items', 'venta']);

        // Misma hoja que la impresión del navegador: un solo diseño que mantener.
        return Pdf::loadView('catalogo.cotizacion-imprimir', [
            'cotizacion' => $cotizacion,
            'pdf' => true,
            'logo' => public_path('images/logo/pixel-logo-horizontal.png'),
        ])->output();
    }

    /**
     * Aprueba la solicitud y fija el descuento.
     *
     * El total se recalcula acá: el navegador no decide cifras. El descuento
     * debe estar entre cero y el subtotal y respetar el límite del rol de
     * quien aprueba (`roles.descuento_maximo`, HU-5.10).
     *
     * @throws DomainException si no está vigente o el descuento no es válido
     */
    public function aprobar(Cotizacion $cotizacion, User $user, float $descuento): Cotizacion
    {
        return DB::transaction(function () use ($cotizacion, $user, $descuento) {
            $fresh = Cotizacion::query()->lockForUpdate()->findOrFail($cotizacion->id);

            if ($fresh->estado !== 'Vigente') {
                throw new DomainException('Solo se aprueba una cotización vigente.');
            }

            // El comando que marca vencidas puede no haber corrido todavía.
            if ($fresh->fecha_vencimiento->isPast()) {
                throw new DomainException('La cotización venció. Pedí una nueva antes de aprobarla.');
            }

            $subtotal = (float) $fresh->subtotal;
            $descuento = round($descuento, 2);

            if ($descuento < 0) {
                throw new DomainException('El descuento no puede ser negativo.');
            }

            if ($descuento > $subtotal) {
                throw new DomainException('El descuento no puede superar el subtotal.');
            }

            // Sin rol no hay límite que respetar: se rechaza en vez de dejar
            // pasar cualquier descuento. Con varios roles vale el más amplio.
            $roles = $user->getRoleNames();

            if ($roles->isEmpty()) {
                throw new DomainException('Tu usuario no tiene un rol con límite de descuento.');
            }

            $permitido = $roles->contains(
                fn (string $rol): bool => $this->descuentos->validar($rol, $descuento, $subtotal)
            );

            if (! $permitido) {
                throw new DomainException('El descuento supera el límite autorizado para tu rol.');
            }

            $fresh->update([
                'descuento' => $descuento,
                'total' => max(0, $subtotal - $descuento),
                'estado' => Cotizacion::ESTADO_APROBADA,
                'aprobada_at' => now(),
                'aprobada_por_id' => $user->id,
            ]);

            return $fresh;
        });
    }

    /**
     * Anula una cotización vigente.
     */
    public function anular(Cotizacion $cotizacion): void
    {
        $cotizacion->update(['estado' => 'Anulada']);
    }

    /**
     * Convierte la cotización en una venta (estado Pendiente) y la marca como
     * Convertida. Solo se convierten los ítems con producto asociado.
     *
     * @throws DomainException si ningún ítem tiene producto asociado
     */
    public function convertirAVenta(Cotizacion $cotizacion, User $user): Venta
    {
        return DB::transaction(function () use ($cotizacion, $user) {
            $cotizacion->load('items');

            $items = $cotizacion->items->filter(fn (CotizacionItem $i): bool => $i->producto_id !== null);

            if ($items->isEmpty()) {
                throw new DomainException(
                    'No se puede convertir la cotización: ningún ítem tiene producto asociado.'
                );
            }

            // Una solicitud del catálogo pasa a pago: la venta queda como
            // pedido web con su token, y el cliente la paga desde el enlace
            // público. Una cotización de mostrador sigue siendo venta del POS.
            $esWeb = $cotizacion->esSolicitudWeb();

            $venta = Venta::create([
                'operacion_id' => (string) Str::uuid(),
                'fecha' => now(),
                'user_id' => $user->id,
                'cliente_id' => $cotizacion->cliente_id,
                'total' => $cotizacion->total,
                'descuento' => $cotizacion->descuento,
                'estado' => 'Pendiente',
                'origen' => $esWeb ? 'web' : 'pos',
                'cotizacion_id' => $cotizacion->id,
                'token_confirmacion' => $esWeb ? bin2hex(random_bytes(24)) : null,
            ]);

            foreach ($items as $item) {
                $venta->detalles()->create([
                    'producto_id' => $item->producto_id,
                    'cantidad' => $item->cantidad,
                    'precio_unitario' => $item->precio_unitario,
                    'descuento_item' => 0,
                ]);
            }

            $cotizacion->update(['estado' => 'Convertida']);

            return $venta;
        });
    }

    /**
     * Marca como Vencidas las cotizaciones vigentes cuya fecha ya pasó.
     *
     * @return int cantidad de cotizaciones actualizadas
     */
    public function vencerVencidas(): int
    {
        return Cotizacion::query()
            ->where('estado', 'Vigente')
            ->where('fecha_vencimiento', '<', now())
            ->update(['estado' => 'Vencida']);
    }

    /**
     * Genera un número secuencial anual: COT-AAAA-NNNN.
     */
    private function generarNumero(): string
    {
        $anio = now()->format('Y');
        $ultimo = Cotizacion::query()
            ->where('numero', 'LIKE', "COT-{$anio}-%")
            ->orderByDesc('id')
            ->value('numero');

        $secuencia = $ultimo ? ((int) substr((string) $ultimo, -4)) + 1 : 1;

        return sprintf('COT-%s-%04d', $anio, $secuencia);
    }
}
