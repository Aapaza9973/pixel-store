<?php

declare(strict_types=1);

namespace App\Services;

use App\Exceptions\DomainException;
use App\Models\Venta;
use App\Support\Pagos\ReferenciaPedido;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Checkout hospedado de PagosYa.
 *
 * El navegador nunca ve la API key: el checkout se crea desde el servidor y al
 * comprador solo se le entrega la `checkout_url` que devuelve el proveedor.
 *
 * El `order_id` sale de {@see ReferenciaPedido}, que es el mismo formato que el
 * webhook usa para encontrar el pedido. `success_url` y `cancel_url` vuelven a
 * la pantalla del pedido: el pago real se confirma por webhook, no por el
 * retorno del navegador.
 */
class PagosYaService
{
    /**
     * PagosYa admite como máximo 5 minutos de vigencia en producción; el
     * sandbox acepta más, pero se usa el mismo valor para no divergir.
     */
    private const VIGENCIA_MINUTOS = 5;

    /**
     * Crea el checkout y devuelve la URL a la que redirigir al comprador.
     *
     * @throws DomainException si falta la API key o el proveedor no responde con
     *                         un checkout utilizable (el comprador ve el mensaje)
     */
    public function crearCheckout(Venta $venta, string $token): string
    {
        $apiKey = trim((string) config('pagos.pagosya.api_key'));

        if ($apiKey === '') {
            Log::error('PagosYa sin PAGOSYA_API_KEY: no se puede crear el checkout.', [
                'venta_id' => $venta->id,
            ]);

            throw new DomainException(
                'El pago en línea no está disponible en este momento. '
                .'Escribinos para coordinar la entrega de tu pedido.'
            );
        }

        $url = $this->urlCheckout();

        try {
            $respuesta = Http::withToken($apiKey)
                ->acceptJson()
                ->asJson()
                ->timeout(15)
                ->post($url, $this->cuerpo($venta, $token));
        } catch (ConnectionException $e) {
            Log::error('PagosYa inaccesible al crear el checkout.', [
                'venta_id' => $venta->id,
                'error' => $e->getMessage(),
            ]);

            throw new DomainException(
                'No pudimos conectar con la pasarela de pago. Probá de nuevo en unos minutos.'
            );
        }

        $checkoutUrl = (string) ($respuesta->json('checkout_url') ?? '');

        if (! $respuesta->successful() || $checkoutUrl === '') {
            // El sandbox no devuelve `checkout_url`; esta rama también cubre ese caso.
            Log::error('PagosYa no devolvió un checkout utilizable.', [
                'venta_id' => $venta->id,
                'status' => $respuesta->status(),
                'cuerpo' => $respuesta->json(),
            ]);

            throw new DomainException(
                'No pudimos iniciar el pago en línea. '
                .'Probá de nuevo o escribinos para coordinar la entrega.'
            );
        }

        return $checkoutUrl;
    }

    /**
     * @return array<string, mixed>
     */
    private function cuerpo(Venta $venta, string $token): array
    {
        $retorno = route('pedido.pagar.form', [
            'venta' => $venta->id,
            'token' => $token,
        ]);

        return [
            'amount' => round((float) $venta->total, 2),
            'currency' => (string) config('pagos.pagosya.moneda', 'BOB'),
            'order_id' => ReferenciaPedido::para($venta->id),
            'success_url' => $retorno,
            'cancel_url' => $retorno,
            'metadata' => ['venta_id' => $venta->id],
            'expiration_minutes' => self::VIGENCIA_MINUTOS,
        ];
    }

    /**
     * Endpoint según `PAGOSYA_AMBIENTE`: sandbox y producción son URLs distintas.
     */
    private function urlCheckout(): string
    {
        $ambiente = (string) config('pagos.pagosya.ambiente', 'sandbox');

        return (string) config(
            "pagos.pagosya.urls.{$ambiente}",
            config('pagos.pagosya.urls.sandbox')
        );
    }
}
