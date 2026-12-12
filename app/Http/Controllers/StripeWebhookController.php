<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Pago;
use App\Models\PagoEvento;
use App\Models\Venta;
use App\Services\StripeService;
use App\Services\VentaService;
use App\Support\Pagos\EstadoCheckout;
use App\Support\Pagos\ReferenciaPedido;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Webhook de Stripe (`checkout.session.completed`).
 *
 * Reglas que no se negocian:
 *
 * - La firma se verifica con HMAC-SHA256 sobre `"{timestamp}.{cuerpo crudo}"`,
 *   antes de decodificar el JSON. El secreto es `STRIPE_WEBHOOK_SECRET`
 *   (`whsec_…`), distinto de la clave secreta de la API.
 * - La cabecera `Stripe-Signature` tiene la forma `t=123,v1=abc,v1=def`. Se
 *   acepta cualquiera de las `v1` porque Stripe rota el secreto y firma con más
 *   de una durante la rotación. Un evento con más de 5 minutos de antigüedad se
 *   rechaza: evita reenviar un cuerpo viejo capturado.
 * - Sin secreto configurado no se acredita nada (503).
 * - Solo `checkout.session.completed` con `payment_status = paid` (y
 *   `checkout.session.async_payment_succeeded`) acreditan. Un checkout
 *   `complete` pero `unpaid` se registra y se ignora.
 * - El UNIQUE `(proveedor, evento_id)` absorbe el reintento del proveedor.
 * - Solo se acredita un pedido web **Pendiente**, y solo si el monto (en la
 *   unidad mínima) y la moneda coinciden con el pedido.
 */
class StripeWebhookController extends Controller
{
    /** Antigüedad máxima aceptada para el `t` de la firma. */
    private const TOLERANCIA_SEGUNDOS = 300;

    /** Eventos que confirman dinero cobrado. */
    private const TIPOS_QUE_ACREDITAN = [
        'checkout.session.completed',
        'checkout.session.async_payment_succeeded',
    ];

    public function __invoke(Request $request, VentaService $ventas): JsonResponse
    {
        $secreto = trim((string) config('pagos.stripe.webhook_secret'));

        if ($secreto === '') {
            Log::error('Webhook Stripe rechazado: STRIPE_WEBHOOK_SECRET no está configurado.');

            return $this->respuesta(['error' => 'webhook_no_configurado'], 503);
        }

        $crudo = $request->getContent();

        if (! $this->firmaValida((string) $request->header('Stripe-Signature', ''), $crudo, $secreto)) {
            Log::warning('Webhook Stripe rechazado: firma inválida.', ['ip' => $request->ip()]);

            return $this->respuesta(['error' => 'firma_invalida'], 401);
        }

        $evento = json_decode($crudo, true);

        if (! is_array($evento)) {
            return $this->respuesta(['error' => 'cuerpo_invalido'], 400);
        }

        $eventoId = trim((string) ($evento['id'] ?? ''));
        $tipo = trim((string) ($evento['type'] ?? ''));

        if ($eventoId === '' || $tipo === '') {
            return $this->respuesta(['error' => 'evento_incompleto'], 400);
        }

        $ahora = now();

        $insertado = DB::table('pago_eventos')->insertOrIgnore([
            'proveedor' => StripeService::PROVEEDOR,
            'evento_id' => $eventoId,
            'tipo' => $tipo,
            'payload' => json_encode($evento, JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR),
            'procesado_at' => null,
            'created_at' => $ahora,
            'updated_at' => $ahora,
        ]);

        if ($insertado === 0) {
            return $this->respuesta(['recibido' => true, 'duplicado' => true]);
        }

        $registro = PagoEvento::query()
            ->where('proveedor', StripeService::PROVEEDOR)
            ->where('evento_id', $eventoId)
            ->firstOrFail();

        $sesion = is_array($evento['data']['object'] ?? null) ? $evento['data']['object'] : [];

        if (! in_array($tipo, self::TIPOS_QUE_ACREDITAN, true)) {
            $registro->update(['procesado_at' => now()]);

            return $this->respuesta(['recibido' => true, 'ignorado' => $tipo]);
        }

        // `checkout.session.completed` llega también con métodos diferidos
        // (transferencias, efectivo en tienda): `complete` no es dinero cobrado.
        if (($sesion['payment_status'] ?? '') !== 'paid') {
            $registro->update(['procesado_at' => now()]);
            Log::warning('Webhook Stripe sin pago confirmado.', [
                'evento_id' => $eventoId,
                'payment_status' => $sesion['payment_status'] ?? null,
            ]);

            return $this->respuesta(['recibido' => true, 'acreditado' => false, 'motivo' => 'pago_no_confirmado']);
        }

        $sessionId = trim((string) ($sesion['id'] ?? ''));
        $orderId = trim((string) ($sesion['client_reference_id'] ?? ''));
        $ventaId = ReferenciaPedido::ventaId($orderId);

        // Respaldo: si el `client_reference_id` se perdió, `metadata.venta_id`
        // permite reconstruir la misma referencia.
        if ($ventaId === null && isset($sesion['metadata']['venta_id']) && is_numeric($sesion['metadata']['venta_id'])) {
            $ventaId = (int) $sesion['metadata']['venta_id'];
            $orderId = ReferenciaPedido::para($ventaId);
        }

        $montoCentavos = $sesion['amount_total'] ?? null;
        $monedaEvento = strtoupper(trim((string) ($sesion['currency'] ?? '')));
        $monedaEsperada = strtoupper((string) config('pagos.stripe.moneda', 'BOB'));

        if ($ventaId === null) {
            Log::warning('Webhook Stripe con cliente de referencia desconocido.', ['referencia' => $orderId]);
            $registro->update(['procesado_at' => now()]);

            return $this->respuesta(['recibido' => true, 'acreditado' => false, 'motivo' => 'pedido_desconocido']);
        }

        $resultado = DB::transaction(function () use (
            $ventas,
            $ventaId,
            $sessionId,
            $montoCentavos,
            $monedaEvento,
            $monedaEsperada
        ): array {
            $venta = Venta::whereKey($ventaId)->lockForUpdate()->first();

            if ($venta === null || $venta->origen !== 'web') {
                return ['acreditado' => false, 'motivo' => 'pedido_desconocido'];
            }

            if ($monedaEvento !== $monedaEsperada) {
                return ['acreditado' => false, 'motivo' => 'moneda_no_coincide'];
            }

            // Stripe informa en la unidad mínima: 10000 son Bs 100,00.
            $montoEvento = is_numeric($montoCentavos) ? round(((float) $montoCentavos) / 100, 2) : null;

            if ($montoEvento === null || abs($montoEvento - round((float) $venta->total, 2)) >= 0.005) {
                return ['acreditado' => false, 'motivo' => 'monto_no_coincide'];
            }

            if ($venta->estado !== 'Pendiente') {
                return ['acreditado' => false, 'motivo' => 'pedido_no_pendiente', 'estado' => $venta->estado];
            }

            $cobrado = $ventas->pagarPedidoWeb(
                $venta,
                null,
                'Tarjeta',
                $sessionId !== '' ? $sessionId : 'STRIPE-'.$venta->id
            );

            Pago::where('venta_id', $venta->id)->update([
                'proveedor' => StripeService::PROVEEDOR,
                'estado_externo' => EstadoCheckout::COMPLETADO,
            ]);

            return ['acreditado' => true, 'motivo' => null, 'venta_id' => $cobrado->id];
        });

        if (in_array($resultado['motivo'] ?? null, ['monto_no_coincide', 'moneda_no_coincide'], true)) {
            Log::error('Webhook Stripe con monto o moneda distintos al pedido.', [
                'evento_id' => $eventoId,
                'venta_id' => $ventaId,
                'monto_centavos' => $montoCentavos,
                'moneda_evento' => $monedaEvento,
            ]);
        } elseif ($resultado['acreditado'] !== true) {
            Log::warning('Webhook Stripe sin acreditar.', $resultado + ['evento_id' => $eventoId]);
        }

        $registro->update(['procesado_at' => now()]);

        return $this->respuesta(['recibido' => true] + $resultado);
    }

    /**
     * Verifica `Stripe-Signature: t=<unix>,v1=<hex>[,v1=<hex>]`.
     *
     * Se construye el cuerpo firmado con el `t` que mandó Stripe, no con la hora
     * actual: si se recalculara con otra marca, la firma nunca coincidiría.
     */
    private function firmaValida(string $cabecera, string $crudo, string $secreto): bool
    {
        $marca = null;
        $firmas = [];

        foreach (explode(',', $cabecera) as $parte) {
            $trozos = explode('=', trim($parte), 2);

            if (count($trozos) !== 2) {
                continue;
            }

            [$clave, $valor] = $trozos;

            if ($clave === 't' && ctype_digit($valor)) {
                $marca = (int) $valor;
            } elseif ($clave === 'v1') {
                $firmas[] = strtolower($valor);
            }
        }

        if ($marca === null || $firmas === []) {
            return false;
        }

        if (abs(now()->getTimestamp() - $marca) > self::TOLERANCIA_SEGUNDOS) {
            return false;
        }

        $esperada = hash_hmac('sha256', $marca.'.'.$crudo, $secreto);

        foreach ($firmas as $firma) {
            if (preg_match('/^[0-9a-f]{64}$/', $firma) === 1 && hash_equals($esperada, $firma)) {
                return true;
            }
        }

        return false;
    }

    /**
     * @param  array<string, mixed>  $datos
     */
    private function respuesta(array $datos, int $estado = 200): JsonResponse
    {
        return response()->json($datos, $estado);
    }
}
