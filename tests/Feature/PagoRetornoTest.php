<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Pago;
use App\Models\Venta;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/**
 * T04 — rutas de retorno del checkout (`success_url` y `cancel_url`).
 *
 * El retorno consulta el estado real del checkout y lo muestra, pero **no
 * acredita**: aunque el proveedor diga `completed`, el pedido sigue Pendiente
 * hasta que llega el webhook firmado. Estas pruebas fijan justamente eso.
 */
class PagoRetornoTest extends TestCase
{
    use DatabaseTransactions;

    private const URL_ESTADO = 'https://sandbox.pagosya.test/functions/v1/get-checkout-status';

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'pagos.modo' => 'produccion',
            'pagos.proveedor' => 'pagosya',
            'pagos.pagosya.ambiente' => 'sandbox',
            'pagos.pagosya.api_key' => 'sk_test_prueba',
            'pagos.pagosya.moneda' => 'BOB',
            'pagos.pagosya.urls.estado' => self::URL_ESTADO,
        ]);
    }

    public function test_el_retorno_consulta_el_estado_con_get_y_checkout_id(): void
    {
        $venta = $this->crearPedido();
        $this->registrarCheckout($venta, 'chk_1');
        $this->fingirEstado('pending');

        $this->get($this->urlRetorno($venta))
            ->assertOk()
            ->assertSee('Tu pago está en proceso');

        Http::assertSent(function (Request $request): bool {
            return $request->method() === 'GET'
                && str_contains($request->url(), 'get-checkout-status')
                && $request['checkout_id'] === 'chk_1'
                && $request->hasHeader('Authorization', 'Bearer sk_test_prueba');
        });
    }

    public function test_un_pago_confirmado_en_el_checkout_no_acredita_por_si_solo(): void
    {
        $venta = $this->crearPedido();
        $this->registrarCheckout($venta, 'chk_ok');
        $this->fingirEstado('completed');

        $this->get($this->urlRetorno($venta))
            ->assertOk()
            ->assertSee('El banco confirmó tu pago')
            ->assertDontSee('Pago confirmado. Estamos preparando');

        // Solo el webhook firmado acredita: el pedido y el pago siguen igual.
        $this->assertSame('Pendiente', $venta->fresh()->estado);
        $this->assertSame('Pendiente', $venta->fresh()->pagos()->firstOrFail()->estado);
        $this->assertDatabaseMissing('ingresos', ['venta_id' => $venta->id]);
    }

    public function test_un_pedido_ya_pagado_muestra_la_confirmacion(): void
    {
        $venta = $this->crearPedido('Pagado');
        $this->registrarCheckout($venta, 'chk_pagado', 'Completado');
        $this->fingirEstado('completed');

        $this->get($this->urlRetorno($venta))
            ->assertOk()
            ->assertSee('Pago confirmado. Estamos preparando tu pedido.');
    }

    public function test_un_checkout_vencido_ofrece_reintentar_el_pago(): void
    {
        $venta = $this->crearPedido();
        $this->registrarCheckout($venta, 'chk_vencido');
        $this->fingirEstado('expired');

        $this->get($this->urlRetorno($venta))
            ->assertOk()
            ->assertSee('venció o no se completó')
            ->assertSee('Reintentar el pago');

        $this->assertSame('Pendiente', $venta->fresh()->estado);
    }

    public function test_la_vuelta_cancelada_tambien_consulta_el_estado(): void
    {
        $venta = $this->crearPedido();
        $this->registrarCheckout($venta, 'chk_cancel');
        $this->fingirEstado('processing');

        // Aunque la vuelta sea la de cancelación, manda el estado del proveedor.
        $this->get($this->urlCancelado($venta))
            ->assertOk()
            ->assertSee('Tu pago está en proceso');

        Http::assertSentCount(1);
    }

    public function test_sin_checkout_registrado_no_consulta_al_proveedor(): void
    {
        Http::fake();

        $venta = $this->crearPedido();

        $this->get($this->urlRetorno($venta))
            ->assertOk()
            ->assertSee('No encontramos un checkout de pago');

        Http::assertNothingSent();
    }

    public function test_si_la_consulta_falla_se_muestra_el_mensaje_sin_romper_el_retorno(): void
    {
        $venta = $this->crearPedido();
        $this->registrarCheckout($venta, 'chk_error');
        Http::fake([
            self::URL_ESTADO.'*' => Http::response(['error' => 'BILLING_STATUS_UNAVAILABLE'], 503),
        ]);

        $this->get($this->urlRetorno($venta))
            ->assertOk()
            ->assertSee('No pudimos consultar el estado del pago');

        $this->assertSame('Pendiente', $venta->fresh()->estado);
    }

    public function test_un_token_invalido_responde_404_sin_consultar(): void
    {
        Http::fake();

        $venta = $this->crearPedido();
        $this->registrarCheckout($venta, 'chk_1');

        $this->get(route('pedido.pago.retorno', ['venta' => $venta->id, 'token' => 'token-falso']))
            ->assertNotFound();

        Http::assertNothingSent();
    }

    public function test_en_modo_simulado_no_se_consulta_al_proveedor(): void
    {
        config(['pagos.modo' => 'simulado']);
        Http::fake();

        $venta = $this->crearPedido();

        Pago::create([
            'venta_id' => $venta->id,
            'monto' => $venta->total,
            'metodo' => 'Tarjeta',
            'estado' => 'Completado',
            'referencia' => 'SIMULADO-'.$venta->id,
        ]);

        $this->get($this->urlRetorno($venta))
            ->assertOk()
            ->assertSee('modo simulación');

        Http::assertNothingSent();
    }

    private function urlRetorno(Venta $venta): string
    {
        return route('pedido.pago.retorno', [
            'venta' => $venta->id,
            'token' => $venta->token_confirmacion,
        ]);
    }

    private function urlCancelado(Venta $venta): string
    {
        return route('pedido.pago.cancelado', [
            'venta' => $venta->id,
            'token' => $venta->token_confirmacion,
        ]);
    }

    private function registrarCheckout(Venta $venta, string $checkoutId, string $estado = 'Pendiente'): Pago
    {
        return Pago::create([
            'venta_id' => $venta->id,
            'monto' => $venta->total,
            'metodo' => 'QR',
            'estado' => $estado,
            'referencia' => $checkoutId,
        ]);
    }

    private function fingirEstado(string $estado, array $extra = []): void
    {
        Http::fake([
            self::URL_ESTADO.'*' => Http::response(array_merge([
                'checkout_id' => 'chk_1',
                'status' => $estado,
                'amount' => 100,
                'currency' => 'BOB',
            ], $extra)),
        ]);
    }

    private function crearPedido(string $estado = 'Pendiente'): Venta
    {
        return Venta::create([
            'fecha' => now(),
            'total' => 100,
            'descuento' => 0,
            'descuento_porcentaje' => 0,
            'puntos_canjeados' => 0,
            'estado' => $estado,
            'origen' => 'web',
            'token_confirmacion' => bin2hex(random_bytes(24)),
        ]);
    }
}
