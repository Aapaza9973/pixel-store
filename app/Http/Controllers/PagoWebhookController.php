<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Pago;
use App\Models\PagoEvento;
use App\Models\Venta;
use App\Services\PagosYaService;
use App\Services\VentaService;
use App\Support\Pagos\EstadoCheckout;
use App\Support\Pagos\ReferenciaPedido;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Webhook de PagosYa (T44).
 *
 * Reglas que no se negocian:
 *
 * - La firma se verifica con HMAC-SHA256 sobre el cuerpo **crudo**, antes de
 *   decodificarlo: parsear y reserializar el JSON cambia bytes y rompería la
 *   firma. El secreto es `PAGOSYA_WEBHOOK_SECRET`, distinto de la API key.
 * - Sin secreto configurado no se acredita nada (503): cobrar a ciegas es peor
 *   que rechazar el evento.
 * - Solo `checkout.completed` acredita; `pending`, `processing`, `expired`,
 *   `failed` y `cancelled` se registran y se ignoran.
 * - El UNIQUE `(proveedor, evento_id)` absorbe el reintento del proveedor: el
 *   segundo POST responde 200 "duplicado" sin volver a tocar el pedido.
 * - Solo se acredita un pedido web **Pendiente**. Un pedido ya pagado (o
 *   cancelado por `pedidos:expirar`) no se revive desde un webhook: se
 *   responde 200 con el motivo y se deja rastro en el log.
 * - El **monto y la moneda** del evento tienen que coincidir con el pedido. Un
 *   evento firmado por Bs 1 sobre un pedido de Bs 2.500 se registra, no se
 *   acredita y se loguea como error.
 */
class PagoWebhookController extends Controller
{
    public function __invoke(Request $request, VentaService $ventas): JsonResponse
    {
        $secreto = (string) config('pagos.pagosya.webhook_secret');

        if ($secreto === '') {
            Log::error('Webhook PagosYa rechazado: PAGOSYA_WEBHOOK_SECRET no está configurado.');

            return $this->respuesta(['error' => 'webhook_no_configurado'], 503);
        }

        $crudo = $request->getContent();
        $firma = $this->normalizarFirma((string) $request->header('X-PagosYa-Signature', ''));

        if ($firma === '' || ! hash_equals(hash_hmac('sha256', $crudo, $secreto), $firma)) {
            Log::warning('Webhook PagosYa rechazado: firma inválida.', ['ip' => $request->ip()]);

            return $this->respuesta(['error' => 'firma_invalida'], 401);
        }

        $evento = json_decode($crudo, true);

        if (! is_array($evento)) {
            return $this->respuesta(['error' => 'cuerpo_invalido'], 400);
        }

        $eventoId = trim((string) ($evento['id'] ?? $evento['event_id'] ?? ''));
        $tipo = trim((string) ($evento['type'] ?? $evento['event'] ?? ''));

        if ($eventoId === '' || $tipo === '') {
            return $this->respuesta(['error' => 'evento_incompleto'], 400);
        }

        // `insertOrIgnore` se apoya en ON CONFLICT DO NOTHING: el reintento no
        // lanza excepción ni deja abortada una transacción externa (PostgreSQL
        // rechazaría cualquier query posterior a un UNIQUE violado).
        $ahora = now();

        $insertado = DB::table('pago_eventos')->insertOrIgnore([
            'proveedor' => PagosYaService::PROVEEDOR,
            'evento_id' => $eventoId,
            'tipo' => $tipo,
            'payload' => json_encode($evento, JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR),
            'procesado_at' => null,
            'created_at' => $ahora,
            'updated_at' => $ahora,
        ]);

        if ($insertado === 0) {
            // Reintento del proveedor: el pedido ya se procesó con este evento.
            return $this->respuesta(['recibido' => true, 'duplicado' => true]);
        }

        $registro = PagoEvento::query()
            ->where('proveedor', PagosYaService::PROVEEDOR)
            ->where('evento_id', $eventoId)
            ->firstOrFail();

        if ($tipo !== 'checkout.completed') {
            $registro->update(['procesado_at' => now()]);

            return $this->respuesta(['recibido' => true, 'ignorado' => $tipo]);
        }

        $datos = is_array($evento['data'] ?? null) ? $evento['data'] : $evento;
        $orderId = (string) ($datos['order_id'] ?? '');
        $checkoutId = trim((string) ($datos['checkout_id'] ?? ''));
        $montoEvento = $datos['amount'] ?? null;
        $monedaEvento = strtoupper(trim((string) ($datos['currency'] ?? '')));
        $monedaEsperada = (string) config('pagos.pagosya.moneda', 'BOB');
        $ventaId = ReferenciaPedido::ventaId($orderId);

        if ($ventaId === null) {
            Log::warning('Webhook PagosYa con order_id desconocido.', ['order_id' => $orderId]);
            $registro->update(['procesado_at' => now()]);

            return $this->respuesta(['recibido' => true, 'acreditado' => false, 'motivo' => 'order_id_desconocido']);
        }

        $resultado = DB::transaction(function () use (
            $ventas,
            $ventaId,
            $checkoutId,
            $montoEvento,
            $monedaEvento,
            $monedaEsperada
        ): array {
            // Lock sobre el pedido: dos entregas simultáneas del mismo evento
            // (o del webhook y el cobro manual) no pueden acreditarlo dos veces.
            $venta = Venta::whereKey($ventaId)->lockForUpdate()->first();

            if ($venta === null || $venta->origen !== 'web') {
                return ['acreditado' => false, 'motivo' => 'pedido_desconocido'];
            }

            // El evento tiene que ser de la misma moneda y del mismo monto que el
            // pedido: un cobro parcial (o en otra divisa) no salda la venta.
            if ($monedaEvento !== $monedaEsperada) {
                return ['acreditado' => false, 'motivo' => 'moneda_no_coincide'];
            }

            if (! is_numeric($montoEvento)
                || abs(round((float) $montoEvento, 2) - round((float) $venta->total, 2)) >= 0.005) {
                return ['acreditado' => false, 'motivo' => 'monto_no_coincide'];
            }

            if ($venta->estado !== 'Pendiente') {
                return ['acreditado' => false, 'motivo' => 'pedido_no_pendiente', 'estado' => $venta->estado];
            }

            // T47: el cobro deja el `Pago` dentro del servicio. Reutiliza la
            // fila `Pendiente` que creó el checkout (una venta, un pago) y
            // completa el método y la referencia del proveedor.
            $cobrado = $ventas->pagarPedidoWeb(
                $venta,
                null,
                'QR',
                $checkoutId !== '' ? $checkoutId : 'PAGOSYA-'.$venta->id
            );

            // T02: el pago queda con su proveedor y el estado que informó el
            // evento. `estado` (interno) ya lo puso `pagarPedidoWeb`.
            Pago::where('venta_id', $venta->id)->update([
                'proveedor' => PagosYaService::PROVEEDOR,
                'estado_externo' => EstadoCheckout::COMPLETADO,
            ]);

            return ['acreditado' => true, 'motivo' => null, 'venta_id' => $cobrado->id];
        });

        if (in_array($resultado['motivo'] ?? null, ['monto_no_coincide', 'moneda_no_coincide'], true)) {
            // No es un reintento fallido: es un evento firmado que no corresponde
            // al pedido. Se loguea como error para revisarlo a mano.
            Log::error('Webhook PagosYa con monto o moneda distintos al pedido.', [
                'evento_id' => $eventoId,
                'venta_id' => $ventaId,
                'monto_evento' => $montoEvento,
                'moneda_evento' => $monedaEvento,
            ]);
        } elseif ($resultado['acreditado'] !== true) {
            Log::warning('Webhook PagosYa sin acreditar.', $resultado + ['evento_id' => $eventoId]);
        }

        $registro->update(['procesado_at' => now()]);

        return $this->respuesta(['recibido' => true] + $resultado);
    }

    /**
     * PagosYa firma en hexadecimal; se tolera el prefijo `sha256=` que usan
     * otros proveedores para no rechazar un cuerpo correcto por el formato.
     */
    private function normalizarFirma(string $firma): string
    {
        $firma = strtolower(trim($firma));

        if (str_starts_with($firma, 'sha256=')) {
            $firma = substr($firma, 7);
        }

        return preg_match('/^[0-9a-f]{64}$/', $firma) === 1 ? $firma : '';
    }

    /**
     * @param  array<string, mixed>  $datos
     */
    private function respuesta(array $datos, int $estado = 200): JsonResponse
    {
        return response()->json($datos, $estado);
    }
}
