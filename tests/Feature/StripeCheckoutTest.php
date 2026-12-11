<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Categoria;
use App\Models\Producto;
use App\Models\Venta;
use App\Services\VentaService;
use App\Support\Pagos\ReferenciaPedido;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Tests\TestCase;

/**
 * Checkout de Stripe (Checkout Sessions) detrás de `pagos.proveedor = stripe`.
 *
 * Todo corre con claves de prueba falsas y `Http::fake`: ningún test sale a la
 * red ni usa una clave real.
 */
class StripeCheckoutTest extends TestCase
{
    use DatabaseTransactions;

    private const URL_SESIONES = 'https://api.stripe.com/v1/checkout/sessions';

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'pagos.modo' => 'produccion',
            'pagos.proveedor' => 'stripe',
            'pagos.stripe.secret_key' => 'sk_test_prueba',
            'pagos.stripe.moneda' => 'BOB',
        ]);
    }

    public function test_crea_la_sesion_de_stripe_y_redirige_al_comprador(): void
    {
        Http::fake([
            self::URL_SESIONES => Http::response([
                'id' => 'cs_test_1',
                'url' => 'https://checkout.stripe.com/c/pay/cs_test_1',
                'status' => 'open',
                'payment_status' => 'unpaid',
            ]),
        ]);

        $venta = $this->crearPedido();

        $this->post($this->urlPagar($venta))
            ->assertRedirect('https://checkout.stripe.com/c/pay/cs_test_1');

        Http::assertSent(function (Request $request) use ($venta): bool {
            return $request->url() === self::URL_SESIONES
                && $request->hasHeader('Authorization', 'Bearer sk_test_prueba')
                // Bs 100,00 viajan en la unidad mínima: 10000.
                && (int) $request['line_items[0][price_data][unit_amount]'] === 10000
                && $request['line_items[0][price_data][currency]'] === 'bob'
                && $request['client_reference_id'] === ReferenciaPedido::para($venta->id)
                && $request['metadata[venta_id]'] === (string) $venta->id
                && $request['success_url'] === route('pedido.pago.retorno', [
                    'venta' => $venta->id,
                    'token' => $venta->token_confirmacion,
                ])
                && $request['cancel_url'] === route('pedido.pago.cancelado', [
                    'venta' => $venta->id,
                    'token' => $venta->token_confirmacion,
                ]);
        });

        // El checkout no acredita: el pedido sigue Pendiente hasta el webhook.
        $this->assertSame('Pendiente', $venta->fresh()->estado);
        $this->assertDatabaseHas('pagos', [
            'venta_id' => $venta->id,
            'metodo' => 'Tarjeta',
            'estado' => 'Pendiente',
            'referencia' => 'cs_test_1',
            'proveedor' => 'stripe',
        ]);
    }

    public function test_sin_clave_secreta_no_llama_a_stripe_y_avisa_al_comprador(): void
    {
        config(['pagos.stripe.secret_key' => '']);
        Http::fake();

        $venta = $this->crearPedido();

        $this->post($this->urlPagar($venta))
            ->assertOk()
            ->assertSee('El pago en línea no está disponible');

        Http::assertNothingSent();
        $this->assertSame('Pendiente', $venta->fresh()->estado);
        $this->assertDatabaseCount('pagos', 0);
    }

    public function test_una_respuesta_de_error_no_redirige_ni_crea_el_pago(): void
    {
        Http::fake([
            self::URL_SESIONES => Http::response([
                'error' => ['code' => 'api_key_invalid', 'message' => 'Invalid API Key provided'],
            ], 401),
        ]);

        $venta = $this->crearPedido();

        $this->post($this->urlPagar($venta))
            ->assertOk()
            ->assertSee('No pudimos iniciar el pago')
            ->assertDontSee('Invalid API Key');

        $this->assertDatabaseCount('pagos', 0);
    }

    public function test_la_pantalla_de_pago_nombra_a_la_pasarela_configurada(): void
    {
        $venta = $this->crearPedido();

        $this->get($this->urlForm($venta))
            ->assertOk()
            ->assertSee('con Stripe')
            ->assertDontSee('PagosYa');
    }

    public function test_pide_el_checkout_con_el_correo_del_comprador(): void
    {
        Http::fake([
            self::URL_SESIONES => Http::response([
                'id' => 'cs_test_2',
                'url' => 'https://checkout.stripe.com/c/pay/cs_test_2',
                'status' => 'open',
                'payment_status' => 'unpaid',
            ]),
        ]);

        $categoria = Categoria::create(['nombre' => 'Categoría Recibo', 'tipo' => 'Componente']);

        $producto = Producto::create([
            'categoria_id' => $categoria->id,
            'nombre' => 'Mouse Recibo',
            'precio_unitario' => 100,
            'stock' => 3,
            'umbral_alerta' => 1,
        ]);

        $venta = app(VentaService::class)->crearPedidoOnline(
            [['producto_id' => $producto->id, 'cantidad' => 1]],
            [
                'nombre' => 'Rosa Compradora',
                'nit_ci' => '7654323',
                'telefono' => '71234569',
                'email' => 'rosa@example.com',
                'direccion' => 'Av. Arce 100',
            ],
            (string) Str::uuid()
        );

        $this->post($this->urlPagar($venta))
            ->assertRedirect('https://checkout.stripe.com/c/pay/cs_test_2');

        // Stripe usa este correo para el recibo de cobro del comprador.
        Http::assertSent(fn (Request $request): bool => $request['customer_email'] === 'rosa@example.com');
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
