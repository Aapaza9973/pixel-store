<?php

declare(strict_types=1);

namespace App\Services;

use App\Contracts\PasarelaPago;
use App\Exceptions\DomainException;
use App\Models\Venta;
use App\Support\Pagos\EstadoCheckout;
use App\Support\Pagos\ReferenciaPedido;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Checkout hospedado de Stripe (Checkout Sessions).
 *
 * El navegador nunca ve la clave secreta: la sesión se crea desde el servidor y
 * al comprador solo se le entrega la `url` que devuelve Stripe.
 *
 * Se usa la API REST con `Http`, igual que el resto de los servicios del
 * proyecto, para no sumar una dependencia por cinco llamadas. Stripe espera el
 * cuerpo en `application/x-www-form-urlencoded` con claves entre corchetes
 * (`line_items[0][price_data][unit_amount]`), y el monto en la unidad mínima de
 * la moneda: BOB tiene dos decimales, así que Bs 100,00 viaja como 10000.
 *
 * {@see consultarEstado()} usa el mismo endpoint de sesiones. Sirve para ver
 * qué pasó cuando el webhook no llega; acreditar es trabajo del webhook
 * firmado (`StripeWebhookController`).
 */
final class StripeService implements PasarelaPago
{
    /** Identificador del proveedor tal como se guarda en `pagos` y `pago_eventos`. */
    public const PROVEEDOR = 'stripe';

    private const URL_SESIONES = 'https://api.stripe.com/v1/checkout/sessions';

    public function proveedor(): string
    {
        return self::PROVEEDOR;
    }

    public function metodo(): string
    {
        return 'Tarjeta';
    }

    public function nombre(): string
    {
        return 'Stripe';
    }

    /**
     * @return array{checkout_url: string, checkout_id: string, qr: null}
     *
     * @throws DomainException si falta la clave o Stripe no devuelve una sesión
     *                         utilizable (el mensaje es apto para el comprador)
     */
    public function crearCheckout(Venta $venta, string $token): array
    {
        $clave = trim((string) config('pagos.stripe.secret_key'));

        if ($clave === '') {
            Log::error('Stripe sin STRIPE_SECRET_KEY: no se puede crear el checkout.', [
                'venta_id' => $venta->id,
            ]);

            throw new DomainException(
                'El pago en línea no está disponible en este momento. '
                .'Escribinos para coordinar la entrega de tu pedido.'
            );
        }

        try {
            $respuesta = Http::withToken($clave)
                ->asForm()
                ->acceptJson()
                ->timeout(15)
                ->post(self::URL_SESIONES, $this->cuerpo($venta, $token));
        } catch (ConnectionException $e) {
            Log::error('Stripe inaccesible al crear el checkout.', [
                'venta_id' => $venta->id,
                'error' => $e->getMessage(),
            ]);

            throw new DomainException(
                'No pudimos conectar con la pasarela de pago. Probá de nuevo en unos minutos.'
            );
        }

        $url = (string) ($respuesta->json('url') ?? '');
        $id = trim((string) ($respuesta->json('id') ?? ''));

        if (! $respuesta->successful() || $url === '' || $id === '') {
            // El mensaje de Stripe se guarda en el log, nunca se muestra: puede
            // traer detalles de la cuenta y del modo (prueba o real).
            Log::error('Stripe no devolvió un checkout utilizable.', [
                'venta_id' => $venta->id,
                'status' => $respuesta->status(),
                'codigo' => $respuesta->json('error.code'),
                'error' => $respuesta->json('error.message'),
            ]);

            throw new DomainException(
                'No pudimos iniciar el pago en línea. '
                .'Probá de nuevo o escribinos para coordinar la entrega.'
            );
        }

        // Stripe siempre redirige a su checkout: no hay QR propio que mostrar.
        return ['checkout_url' => $url, 'checkout_id' => $id, 'qr' => null];
    }

    /**
     * Consulta la sesión (`GET /v1/checkout/sessions/{id}`). No acredita nada.
     *
     * @throws DomainException si falta la clave, Stripe no responde o responde
     *                         con un error
     */
    public function consultarEstado(string $checkoutId): EstadoCheckout
    {
        $checkoutId = trim($checkoutId);

        if ($checkoutId === '') {
            throw new DomainException(
                'No podemos consultar el pago: falta el identificador del checkout.'
            );
        }

        $clave = trim((string) config('pagos.stripe.secret_key'));

        if ($clave === '') {
            Log::error('Stripe sin STRIPE_SECRET_KEY: no se puede consultar el checkout.', [
                'checkout_id' => $checkoutId,
            ]);

            throw new DomainException(
                'El pago en línea no está disponible en este momento. '
                .'Escribinos para coordinar la entrega de tu pedido.'
            );
        }

        try {
            $respuesta = Http::withToken($clave)
                ->acceptJson()
                ->timeout(15)
                ->get(self::URL_SESIONES.'/'.rawurlencode($checkoutId));
        } catch (ConnectionException $e) {
            Log::error('Stripe inaccesible al consultar el checkout.', [
                'checkout_id' => $checkoutId,
                'error' => $e->getMessage(),
            ]);

            throw new DomainException(
                'No pudimos conectar con la pasarela de pago. Probá de nuevo en unos minutos.'
            );
        }

        if ($respuesta->failed()) {
            Log::error('Stripe no devolvió la sesión de checkout.', [
                'checkout_id' => $checkoutId,
                'status' => $respuesta->status(),
                'codigo' => $respuesta->json('error.code'),
            ]);

            throw new DomainException($this->mensajeEstadoFallido($respuesta->status()));
        }

        $sesion = $respuesta->json();

        if (! is_array($sesion)) {
            Log::error('Stripe devolvió una sesión ilegible.', [
                'checkout_id' => $checkoutId,
                'cuerpo' => $respuesta->body(),
            ]);

            throw new DomainException(
                'No pudimos interpretar la respuesta de la pasarela de pago. Probá de nuevo en unos minutos.'
            );
        }

        return EstadoCheckout::desdeRespuesta(self::normalizar($sesion, $checkoutId), $checkoutId);
    }

    /**
     * Traduce una sesión de Stripe al vocabulario del contrato.
     *
     * Stripe tiene dos campos: `status` (open · complete · expired) y
     * `payment_status` (unpaid · paid · no_payment_required). Un checkout
     * `complete` pero `unpaid` todavía no es dinero: queda `processing` y no
     * acredita. `amount_total` llega en la unidad mínima y se devuelve en Bs.
     *
     * @param  array<string, mixed>  $sesion
     * @return array<string, mixed>
     */
    public static function normalizar(array $sesion, string $idRespaldo = ''): array
    {
        $total = $sesion['amount_total'] ?? null;

        return [
            'checkout_id' => (string) ($sesion['id'] ?? $idRespaldo),
            'status' => self::estadoDe($sesion),
            'amount' => is_numeric($total) ? round(((float) $total) / 100, 2) : null,
            'currency' => strtoupper(trim((string) ($sesion['currency'] ?? ''))),
            'order_id' => (string) ($sesion['client_reference_id'] ?? ''),
        ];
    }

    /**
     * @param  array<string, mixed>  $sesion
     */
    public static function estadoDe(array $sesion): string
    {
        $estado = strtolower(trim((string) ($sesion['status'] ?? '')));
        $pago = strtolower(trim((string) ($sesion['payment_status'] ?? '')));

        if ($pago === 'paid') {
            return EstadoCheckout::COMPLETADO;
        }

        return match ($estado) {
            'complete' => EstadoCheckout::PROCESANDO,
            'open' => EstadoCheckout::PENDIENTE,
            'expired' => EstadoCheckout::EXPIRADO,
            // Un estado fuera del contrato se conserva tal cual: no acredita.
            default => $estado,
        };
    }

    /**
     * @return array<string, string|int>
     */
    private function cuerpo(Venta $venta, string $token): array
    {
        $moneda = strtolower((string) config('pagos.stripe.moneda', 'BOB'));

        // Un pedido, una línea: el comprador ve el total del pedido, no el
        // detalle del carrito. El detalle ya está en la ficha del pedido.
        $cuerpo = [
            'mode' => 'payment',
            'locale' => 'es',
            'client_reference_id' => ReferenciaPedido::para($venta->id),
            'metadata[venta_id]' => (string) $venta->id,
            'success_url' => route('pedido.pago.retorno', [
                'venta' => $venta->id,
                'token' => $token,
            ]),
            'cancel_url' => route('pedido.pago.cancelado', [
                'venta' => $venta->id,
                'token' => $token,
            ]),
            'line_items[0][quantity]' => 1,
            'line_items[0][price_data][currency]' => $moneda,
            'line_items[0][price_data][unit_amount]' => (int) round((float) $venta->total * 100),
            'line_items[0][price_data][product_data][name]' => "Pedido #{$venta->id} · Pixel Store",
        ];

        // Correo del comprador: Stripe lo deja escrito y, si el recibo automático
        // está encendido en el panel, le manda su comprobante de cobro. Sin este
        // campo Stripe no tiene a dónde enviarlo.
        $email = trim((string) ($venta->cliente?->email ?? ''));

        if ($email !== '') {
            $cuerpo['customer_email'] = $email;
        }

        return $cuerpo;
    }

    private function mensajeEstadoFallido(int $status): string
    {
        return match (true) {
            $status === 404 => 'La pasarela no reconoce ese checkout: el pago no se inició o ya venció.',
            $status === 429 => 'La pasarela nos pidió esperar unos segundos antes de volver a consultar.',
            $status === 401 => 'La pasarela rechazó nuestras credenciales. Escribinos para coordinar la entrega.',
            default => 'No pudimos consultar el estado del pago. Probá de nuevo en unos minutos.',
        };
    }
}
