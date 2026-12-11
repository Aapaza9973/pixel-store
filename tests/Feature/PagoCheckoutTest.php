<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Venta;
use App\Support\Pagos\ReferenciaPedido;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class PagoCheckoutTest extends TestCase
{
    use DatabaseTransactions;

    private const URL_SANDBOX = 'https://sandbox.pagosya.test/functions/v1/sandbox-create-checkout';

    private const URL_PROD = 'https://api.pagosya.test/functions/v1/create-external-checkout';

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'pagos.modo' => 'produccion',
            'pagos.proveedor' => 'pagosya',
            'pagos.pagosya.ambiente' => 'sandbox',
            'pagos.pagosya.api_key' => 'sk_test_prueba',
            'pagos.pagosya.moneda' => 'BOB',
            'pagos.pagosya.urls.sandbox' => self::URL_SANDBOX,
            'pagos.pagosya.urls.produccion' => self::URL_PROD,
        ]);
    }

    public function test_en_produccion_crea_el_checkout_y_redirige_al_proveedor(): void
    {
        Http::fake([
            self::URL_SANDBOX => Http::response([
                'checkout_id' => 'chk_1',
                'checkout_url' => 'https://checkout.pagosya.test/chk_1',
                'status' => 'pending',
            ]),
        ]);

        $venta = $this->crearPedido();

        $this->post($this->urlPagar($venta))
            ->assertRedirect('https://checkout.pagosya.test/chk_1');

        Http::assertSent(function (Request $request) use ($venta): bool {
            return $request->url() === self::URL_SANDBOX
                && $request->hasHeader('Authorization', 'Bearer sk_test_prueba')
                && (float) $request['amount'] === 100.0
                && $request['currency'] === 'BOB'
                && $request['order_id'] === ReferenciaPedido::para($venta->id)
                && $request['metadata']['venta_id'] === $venta->id
                && $request['success_url'] === route('pedido.pago.retorno', [
                    'venta' => $venta->id,
                    'token' => $venta->token_confirmacion,
                ])
                && $request['cancel_url'] === route('pedido.pago.cancelado', [
                    'venta' => $venta->id,
                    'token' => $venta->token_confirmacion,
                ]);
        });

        // El retorno del navegador no acredita: eso lo hace el webhook firmado.
        // El pago queda Pendiente con el checkout_id, que es lo que permite
        // consultar el estado cuando se vuelve del checkout.
        $this->assertSame('Pendiente', $venta->fresh()->estado);
        $this->assertDatabaseHas('pagos', [
            'venta_id' => $venta->id,
            'estado' => 'Pendiente',
            'referencia' => 'chk_1',
        ]);
    }

    public function test_la_url_del_checkout_cambia_con_el_ambiente(): void
    {
        config(['pagos.pagosya.ambiente' => 'produccion']);

        Http::fake([
            self::URL_PROD => Http::response([
                'checkout_id' => 'chk_prod',
                'checkout_url' => 'https://checkout.pagosya.test/chk_prod',
                'status' => 'pending',
            ]),
        ]);

        $this->post($this->urlPagar($this->crearPedido()))
            ->assertRedirect('https://checkout.pagosya.test/chk_prod');

        Http::assertSent(fn (Request $request): bool => $request->url() === self::URL_PROD);
    }

    public function test_el_sandbox_sin_checkout_url_muestra_el_qr_en_vez_de_fallar(): void
    {
        Http::fake([
            self::URL_SANDBOX => Http::response([
                'checkout_id' => '234a0fa5-c114-4c80-83f6-6dbe1d3375a1',
                'status' => 'pending',
                'qr_code' => 'PAGOSYA-SANDBOX:abc:NON_PAYABLE',
                'warning' => 'El QR del sandbox no es pagable.',
            ], 201),
        ]);

        $venta = $this->crearPedido();

        $this->post($this->urlPagar($venta))
            ->assertOk()
            ->assertSee('PAGOSYA-SANDBOX:abc:NON_PAYABLE')
            ->assertSee('El QR del sandbox no es pagable.')
            ->assertDontSee('No pudimos iniciar el pago');

        $this->assertDatabaseHas('pagos', [
            'venta_id' => $venta->id,
            'estado' => 'Pendiente',
            'referencia' => '234a0fa5-c114-4c80-83f6-6dbe1d3375a1',
            'proveedor' => 'pagosya',
        ]);

        // El QR no acredita nada: el pedido sigue Pendiente hasta el webhook.
        $this->assertSame('Pendiente', $venta->fresh()->estado);
    }

    public function test_el_checkout_con_imagen_qr_muestra_la_imagen(): void
    {
        $imagen = 'data:image/png;base64,iVBORw0KGgo=';

        Http::fake([
            self::URL_SANDBOX => Http::response([
                'checkout_id' => 'chk_qr',
                'status' => 'pending',
                'qr' => ['data_url' => $imagen],
            ], 201),
        ]);

        $this->post($this->urlPagar($this->crearPedido()))
            ->assertOk()
            ->assertSee($imagen, false);
    }

    public function test_un_checkout_sin_url_ni_qr_no_se_acepta(): void
    {
        Http::fake([
            self::URL_SANDBOX => Http::response(['checkout_id' => 'chk_vacio', 'status' => 'pending'], 201),
        ]);

        $venta = $this->crearPedido();

        $this->post($this->urlPagar($venta))
            ->assertOk()
            ->assertSee('No pudimos iniciar el pago');

        $this->assertDatabaseCount('pagos', 0);
        $this->assertSame('Pendiente', $venta->fresh()->estado);
    }

    public function test_sin_api_key_no_redirige_y_avisa_al_comprador(): void
    {
        config(['pagos.pagosya.api_key' => '']);
        Http::fake();

        $venta = $this->crearPedido();

        $this->post($this->urlPagar($venta))
            ->assertOk()
            ->assertSee('El pago en línea no está disponible');

        Http::assertNothingSent();
        $this->assertSame('Pendiente', $venta->fresh()->estado);
    }

    public function test_si_el_proveedor_falla_no_redirige_ni_acredita(): void
    {
        Http::fake([
            self::URL_SANDBOX => Http::response(['error' => 'BILLING_STATUS_UNAVAILABLE'], 503),
        ]);

        $venta = $this->crearPedido();

        $this->post($this->urlPagar($venta))
            ->assertOk()
            ->assertSee('No pudimos iniciar el pago');

        $this->assertSame('Pendiente', $venta->fresh()->estado);
        $this->assertDatabaseCount('pagos', 0);
    }

    public function test_en_produccion_la_pantalla_no_muestra_el_aviso_de_simulacion(): void
    {
        $venta = $this->crearPedido();

        $this->get($this->urlForm($venta))
            ->assertOk()
            ->assertSee('con PagosYa')
            ->assertDontSee('Modo simulación');
    }

    public function test_un_proveedor_distinto_en_produccion_responde_404(): void
    {
        config(['pagos.proveedor' => 'libelula']);

        $venta = $this->crearPedido();

        $this->get($this->urlForm($venta))->assertNotFound();
        $this->post($this->urlPagar($venta))->assertNotFound();
    }

    private function urlPagar(Venta $venta): string
    {
        return route('pedido.pagar', [
            'venta' => $venta->id,
            'token' => $venta->token_confirmacion,
        ]);
    }

    private function urlForm(Venta $venta): string
    {
        return route('pedido.pagar.form', [
            'venta' => $venta->id,
            'token' => $venta->token_confirmacion,
        ]);
    }

    private function crearPedido(): Venta
    {
        return Venta::create([
            'fecha' => now(),
            'total' => 100,
            'descuento' => 0,
            'descuento_porcentaje' => 0,
            'puntos_canjeados' => 0,
            'estado' => 'Pendiente',
            'origen' => 'web',
            'token_confirmacion' => bin2hex(random_bytes(24)),
        ]);
    }
}
