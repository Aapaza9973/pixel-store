<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Pago;
use App\Models\Venta;
use App\Services\VentaService;
use App\Support\Pagos\ReferenciaPedido;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Http;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

/**
 * T02 — `pagos.proveedor` y `pagos.estado_externo`.
 *
 * El pago guarda quién cobró y qué dijo el proveedor, pero el estado interno
 * sigue siendo la única fuente de verdad: un checkout `completed` sin webhook
 * deja `estado_externo = completed` y el pago todavía `Pendiente`.
 */
class PagoProveedorTest extends TestCase
{
    use DatabaseTransactions;

    private const URL_SANDBOX = 'https://sandbox.pagosya.test/functions/v1/sandbox-create-checkout';

    private const URL_ESTADO = 'https://sandbox.pagosya.test/functions/v1/get-checkout-status';

    private const SECRETO = 'whsec_prueba_t02';

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'pagos.modo' => 'produccion',
            'pagos.proveedor' => 'pagosya',
            'pagos.pagosya.ambiente' => 'sandbox',
            'pagos.pagosya.api_key' => 'sk_test_prueba',
            'pagos.pagosya.moneda' => 'BOB',
            'pagos.pagosya.webhook_secret' => self::SECRETO,
            'pagos.pagosya.urls.sandbox' => self::URL_SANDBOX,
            'pagos.pagosya.urls.estado' => self::URL_ESTADO,
        ]);
    }

    public function test_el_checkout_guarda_el_proveedor_y_la_referencia_externa(): void
    {
        Http::fake([
            self::URL_SANDBOX => Http::response([
                'checkout_id' => 'chk_1',
                'checkout_url' => 'https://checkout.pagosya.test/chk_1',
                'status' => 'pending',
            ]),
        ]);

        $venta = $this->crearPedido();

        $this->post(route('pedido.pagar', [
            'venta' => $venta->id,
            'token' => $venta->token_confirmacion,
        ]))->assertRedirect('https://checkout.pagosya.test/chk_1');

        $this->assertDatabaseHas('pagos', [
            'venta_id' => $venta->id,
            'proveedor' => 'pagosya',
            'referencia' => 'chk_1',
            'estado_externo' => null,
            'estado' => 'Pendiente',
        ]);
    }

    public function test_el_retorno_registra_el_estado_externo_sin_acreditar(): void
    {
        $venta = $this->crearPedido();
        $this->registrarCheckout($venta, 'chk_ok');
        $this->fingirEstado('completed');

        $this->get($this->urlRetorno($venta))
            ->assertOk()
            ->assertSee('El banco confirmó tu pago');

        $pago = $venta->fresh()->pagos()->firstOrFail();

        $this->assertSame('pagosya', $pago->proveedor);
        $this->assertSame('completed', $pago->estado_externo);
        // El estado interno no se mueve: solo el webhook firmado acredita.
        $this->assertSame('Pendiente', $pago->estado);
        $this->assertSame('Pendiente', $venta->fresh()->estado);
        $this->assertDatabaseMissing('ingresos', ['venta_id' => $venta->id]);
    }

    public function test_el_webhook_marca_proveedor_y_estado_externo_completed(): void
    {
        $venta = $this->crearPedido();
        $this->registrarCheckout($venta, 'chk_test_1');

        $this->enviar([
            'id' => 'evt_t02',
            'type' => 'checkout.completed',
            'data' => [
                'checkout_id' => 'chk_test_1',
                'order_id' => ReferenciaPedido::para($venta->id),
                'status' => 'completed',
                'amount' => (float) $venta->total,
                'currency' => 'BOB',
            ],
        ])->assertOk()->assertJson(['acreditado' => true]);

        $pago = $venta->fresh()->pagos()->firstOrFail();

        $this->assertSame('pagosya', $pago->proveedor);
        $this->assertSame('completed', $pago->estado_externo);
        $this->assertSame('Completado', $pago->estado);
    }

    public function test_un_cobro_sin_pasarela_no_tiene_proveedor(): void
    {
        $venta = $this->crearPedido();

        app(VentaService::class)->pagarPedidoWeb($venta, null, 'Efectivo');

        $pago = $venta->fresh()->pagos()->firstOrFail();

        $this->assertNull($pago->proveedor);
        $this->assertNull($pago->estado_externo);
        $this->assertSame('Completado', $pago->estado);
    }

    private function urlRetorno(Venta $venta): string
    {
        return route('pedido.pago.retorno', [
            'venta' => $venta->id,
            'token' => $venta->token_confirmacion,
        ]);
    }

    private function registrarCheckout(Venta $venta, string $checkoutId): Pago
    {
        return Pago::create([
            'venta_id' => $venta->id,
            'monto' => $venta->total,
            'metodo' => 'QR',
            'estado' => 'Pendiente',
            'referencia' => $checkoutId,
        ]);
    }

    private function fingirEstado(string $estado): void
    {
        Http::fake([
            self::URL_ESTADO.'*' => Http::response([
                'checkout_id' => 'chk_1',
                'status' => $estado,
                'amount' => 100,
                'currency' => 'BOB',
            ]),
        ]);
    }

    /**
     * @param  array<string, mixed>  $evento
     */
    private function enviar(array $evento): TestResponse
    {
        $crudo = (string) json_encode($evento, JSON_UNESCAPED_SLASHES);

        return $this->call(
            'POST',
            route('pagos.pagosya.webhook'),
            [],
            [],
            [],
            [
                'CONTENT_TYPE' => 'application/json',
                'HTTP_ACCEPT' => 'application/json',
                'HTTP_X_PAGOSYA_SIGNATURE' => hash_hmac('sha256', $crudo, self::SECRETO),
            ],
            $crudo
        );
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
