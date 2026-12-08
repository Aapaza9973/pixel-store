<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Mail\PedidoCancelado;
use App\Models\Categoria;
use App\Models\Producto;
use App\Models\Venta;
use App\Services\VentaService;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Tests\TestCase;

/**
 * T17 — recuperación del pedido con número + token.
 *
 * Sin token no hay acceso, un token inválido es 404, el throttle corta los
 * intentos y cancelar desde la página libera el stock y avisa por correo.
 */
class MiPedidoTest extends TestCase
{
    use DatabaseTransactions;

    private Producto $producto;

    protected function setUp(): void
    {
        parent::setUp();

        Mail::fake();
        $this->seed(RoleSeeder::class);

        $categoria = Categoria::create(['nombre' => 'Categoría Mi Pedido', 'tipo' => 'Componente']);

        $this->producto = Producto::create([
            'categoria_id' => $categoria->id,
            'nombre' => 'Teclado Mi Pedido',
            'precio_unitario' => 80,
            'stock' => 5,
            'umbral_alerta' => 1,
        ]);
    }

    public function test_sin_datos_muestra_el_formulario_de_busqueda(): void
    {
        $this->get(route('pedido.mi'))
            ->assertOk()
            ->assertSee('Mi pedido')
            ->assertSee('Número de pedido')
            ->assertSee('Código del pedido');
    }

    public function test_pedir_el_detalle_sin_token_devuelve_404(): void
    {
        $venta = $this->pedido();

        $this->get(route('pedido.mi', ['pedido' => $venta->id]))->assertNotFound();
    }

    public function test_un_token_invalido_devuelve_404(): void
    {
        $venta = $this->pedido();

        $this->get(route('pedido.mi', [
            'pedido' => $venta->id,
            'token' => str_repeat('x', 48),
        ]))->assertNotFound();
    }

    public function test_muestra_el_estado_y_el_detalle_del_pedido(): void
    {
        $venta = $this->pedido(2);

        $this->get(route('pedido.mi', ['pedido' => $venta->id, 'token' => $venta->token_confirmacion]))
            ->assertOk()
            ->assertSee('#'.str_pad((string) $venta->id, 6, '0', STR_PAD_LEFT))
            ->assertSee('Teclado Mi Pedido')
            ->assertSee('Pendiente')
            ->assertSee('Cancelar pedido');
    }

    public function test_el_throttle_corta_los_intentos_repetidos(): void
    {
        for ($i = 0; $i < 10; $i++) {
            $this->get(route('pedido.mi'))->assertOk();
        }

        $this->get(route('pedido.mi'))->assertStatus(429);
    }

    public function test_cancelar_desde_mi_pedido_libera_el_stock(): void
    {
        $venta = $this->pedido(2);

        $this->assertSame(3, (int) $this->producto->fresh()->stock);

        $response = $this->post(route('pedido.mi.cancelar'), [
            'pedido' => $venta->id,
            'token' => $venta->token_confirmacion,
        ]);

        $response->assertRedirect(route('pedido.mi', [
            'pedido' => $venta->id,
            'token' => $venta->token_confirmacion,
        ]));
        $response->assertSessionHas('success');

        $this->assertSame('Cancelada', $venta->fresh()->estado);
        $this->assertSame(5, (int) $this->producto->fresh()->stock);
        Mail::assertSent(PedidoCancelado::class);
    }

    public function test_cancelar_con_token_invalido_no_toca_el_pedido(): void
    {
        $venta = $this->pedido();

        $this->post(route('pedido.mi.cancelar'), [
            'pedido' => $venta->id,
            'token' => str_repeat('x', 48),
        ])->assertNotFound();

        $this->assertSame('Pendiente', $venta->fresh()->estado);
        Mail::assertNotSent(PedidoCancelado::class);
    }

    private function pedido(int $cantidad = 1): Venta
    {
        return app(VentaService::class)->crearPedidoOnline(
            [['producto_id' => $this->producto->id, 'cantidad' => $cantidad]],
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
