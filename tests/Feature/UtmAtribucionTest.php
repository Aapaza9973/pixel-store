<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Categoria;
use App\Models\Producto;
use App\Models\User;
use App\Models\Venta;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Str;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

/**
 * HU-S3-07: la campaña de la primera visita llega al pedido web.
 *
 * Cubre el recorrido completo: middleware CaptureUtm → sesión → checkout →
 * VentaService → columnas utm_* de `ventas`.
 */
class UtmAtribucionTest extends TestCase
{
    use DatabaseTransactions;

    public function test_la_primera_campana_utm_llega_al_pedido_y_no_se_pisa(): void
    {
        $producto = $this->producto();

        // Primera visita con campaña.
        $this->get('/?utm_source=google&utm_medium=cpc&utm_campaign=verano&utm_term=ssd')
            ->assertOk();

        // Segunda visita con otra campaña: se conserva la primera (primer toque).
        $this->get('/?utm_source=facebook')->assertOk();

        $this->pedido($producto)->assertCreated();

        $venta = Venta::where('origen', 'web')->latest('id')->firstOrFail();

        $this->assertSame('google', $venta->utm_source);
        $this->assertSame('cpc', $venta->utm_medium);
        $this->assertSame('verano', $venta->utm_campaign);
        $this->assertSame('ssd', $venta->utm_term);
        $this->assertNull($venta->utm_content);
    }

    public function test_sin_parametros_utm_el_pedido_queda_sin_atribucion(): void
    {
        $producto = $this->producto();

        $this->get('/')->assertOk();

        $this->pedido($producto)->assertCreated();

        $venta = Venta::where('origen', 'web')->latest('id')->firstOrFail();

        foreach (['utm_source', 'utm_medium', 'utm_campaign', 'utm_term', 'utm_content'] as $columna) {
            $this->assertNull($venta->{$columna}, "La columna {$columna} debería quedar nula.");
        }
    }

    public function test_los_parametros_utm_se_recortan_al_ancho_de_la_columna(): void
    {
        $producto = $this->producto();

        $this->get('/?utm_source='.str_repeat('a', 300))->assertOk();

        $this->pedido($producto)->assertCreated();

        $venta = Venta::where('origen', 'web')->latest('id')->firstOrFail();

        $this->assertSame(255, mb_strlen((string) $venta->utm_source));
    }

    public function test_el_detalle_admin_muestra_la_campana_del_pedido(): void
    {
        $this->seed(RoleSeeder::class);

        $admin = User::where('email', 'admin@pixelstore.com')->firstOrFail();
        $producto = $this->producto();

        $this->get('/?utm_source=google&utm_medium=cpc&utm_campaign=verano&utm_term=ssd&utm_content=banner')
            ->assertOk();

        $this->pedido($producto)->assertCreated();

        $venta = Venta::where('origen', 'web')->latest('id')->firstOrFail();

        $this->actingAs($admin)
            ->get(route('admin.pedidos-web.show', $venta))
            ->assertOk()
            ->assertSee('Atribución')
            ->assertSee('google')
            ->assertSee('cpc')
            ->assertSee('verano')
            ->assertSee('ssd')
            ->assertSee('banner');
    }

    public function test_el_detalle_admin_avisa_cuando_el_pedido_no_trae_campana(): void
    {
        $this->seed(RoleSeeder::class);

        $admin = User::where('email', 'admin@pixelstore.com')->firstOrFail();
        $producto = $this->producto();

        $this->get('/')->assertOk();
        $this->pedido($producto)->assertCreated();

        $venta = Venta::where('origen', 'web')->latest('id')->firstOrFail();

        $this->actingAs($admin)
            ->get(route('admin.pedidos-web.show', $venta))
            ->assertOk()
            ->assertSee('Sin campaña registrada');
    }

    private function producto(): Producto
    {
        $categoria = Categoria::create(['nombre' => 'Categoría UTM', 'tipo' => 'Componente']);

        return Producto::create([
            'categoria_id' => $categoria->id,
            'nombre' => 'Producto UTM',
            'precio_unitario' => 100,
            'stock' => 5,
            'umbral_alerta' => 1,
            'visible_catalogo' => true,
        ]);
    }

    private function pedido(Producto $producto): TestResponse
    {
        return $this->postJson(route('catalogo.checkout.store'), [
            'items' => [['producto_id' => $producto->id, 'cantidad' => 1]],
            'nombre' => 'Ana Compradora',
            'nit_ci' => '7654321',
            'telefono' => '71234567',
            'email' => 'ana@example.com',
            'tipo_entrega' => 'retiro',
            'operacion_id' => (string) Str::uuid(),
        ]);
    }
}
