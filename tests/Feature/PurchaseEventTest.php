<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Categoria;
use App\Models\Producto;
use App\Models\Venta;
use App\Services\VentaService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;
use Tests\TestCase;

/**
 * HU-S3-07: el evento `purchase` cuenta solo pedidos cobrados y se emite en la
 * pantalla que ve el cliente después de pagar (`catalogo/pedido-estado`).
 *
 * La página de gracias muestra un pedido recién creado, todavía `Pendiente`:
 * ahí el evento no existe porque ese pedido no es una venta.
 */
class PurchaseEventTest extends TestCase
{
    use DatabaseTransactions;

    private const URL_ESTADO = 'https://sandbox.pagosya.test/functions/v1/get-checkout-status';

    public function test_un_pago_aprobado_emite_el_evento_purchase_en_la_pantalla_del_pago(): void
    {
        config(['pagos.modo' => 'simulado']);

        $venta = $this->venta();

        $this->post(route('pedido.pagar', [
            'venta' => $venta->id,
            'token' => $venta->token_confirmacion,
        ]))
            ->assertOk()
            ->assertSee('Pago aprobado en modo simulación')
            ->assertSee('pixel_store_purchase_', false)
            ->assertSee('window.dataLayer.push', false)
            ->assertSee('PS-'.$venta->id, false);

        $this->assertSame('Pagado', $venta->fresh()->estado);
    }

    public function test_el_retorno_del_checkout_con_pedido_pagado_emite_el_evento_purchase(): void
    {
        config([
            'pagos.modo' => 'produccion',
            'pagos.proveedor' => 'pagosya',
            'pagos.pagosya.ambiente' => 'sandbox',
            'pagos.pagosya.api_key' => 'sk_test_prueba',
            'pagos.pagosya.moneda' => 'BOB',
            'pagos.pagosya.urls.estado' => self::URL_ESTADO,
        ]);

        Http::fake([
            self::URL_ESTADO.'*' => Http::response([
                'checkout_id' => 'chk_ok',
                'status' => 'completed',
                'amount' => 500,
                'currency' => 'BOB',
            ]),
        ]);

        $venta = $this->venta();
        // El webhook acredita el pedido y deja el checkout como referencia.
        app(VentaService::class)->pagarPedidoWeb($venta, null, 'QR', 'chk_ok');

        $this->get(route('pedido.pago.retorno', [
            'venta' => $venta->id,
            'token' => $venta->token_confirmacion,
        ]))
            ->assertOk()
            ->assertSee('Pago confirmado. Estamos preparando tu pedido.')
            ->assertSee('pixel_store_purchase_', false);
    }

    public function test_un_pedido_pendiente_no_emite_el_evento_purchase(): void
    {
        $venta = $this->venta();

        $this->assertSame('Pendiente', $venta->estado);

        // La pantalla que aloja el evento también se renderiza con el pedido
        // Pendiente (aquí, recién confirmado desde el correo): no debe emitirlo.
        $this->get(route('pedido.confirmar', [
            'venta' => $venta->id,
            'token' => $venta->token_confirmacion,
        ]))
            ->assertOk()
            ->assertSee('Pedido #'.str_pad((string) $venta->id, 6, '0', STR_PAD_LEFT))
            ->assertDontSee('pixel_store_purchase_', false)
            ->assertDontSee('window.dataLayer.push', false);

        $this->get(URL::signedRoute('catalogo.gracias', ['venta' => $venta->id]))
            ->assertOk()
            ->assertDontSee('pixel_store_purchase_', false)
            ->assertDontSee('window.dataLayer.push', false);
    }

    private function venta(): Venta
    {
        $categoria = Categoria::create(['nombre' => 'Categoría Purchase', 'tipo' => 'Componente']);

        $producto = Producto::create([
            'categoria_id' => $categoria->id,
            'nombre' => 'Producto Purchase',
            'precio_unitario' => 500,
            'stock' => 3,
            'umbral_alerta' => 1,
        ]);

        return app(VentaService::class)->crearPedidoOnline(
            [['producto_id' => $producto->id, 'cantidad' => 1]],
            [
                'nombre' => 'Ana Compradora',
                'nit_ci' => '7654321',
                'telefono' => '71234567',
                'email' => 'ana@example.com',
                'direccion' => 'Av. Siempre Viva 742',
            ],
            (string) Str::uuid()
        );
    }
}
