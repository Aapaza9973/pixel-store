<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Categoria;
use App\Models\Cupon;
use App\Models\Producto;
use App\Models\TarifaEnvio;
use App\Models\User;
use App\Models\Venta;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Str;
use Tests\TestCase;

/**
 * T36 — cupones en el checkout.
 *
 * Cupón vigente aplica descuento y consume un uso; vencido, agotado, inactivo,
 * por debajo del mínimo o mayor al total se rechazan sin crear la venta.
 */
class CuponWebTest extends TestCase
{
    use DatabaseTransactions;

    private Producto $producto;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RoleSeeder::class);

        $categoria = Categoria::create(['nombre' => 'Categoría Cupones', 'tipo' => 'Componente']);

        $this->producto = Producto::create([
            'categoria_id' => $categoria->id,
            'nombre' => 'Mouse Cupón',
            'precio_unitario' => 100,
            'stock' => 20,
            'umbral_alerta' => 1,
        ]);
    }

    public function test_un_cupon_porcentual_descuenta_y_consume_un_uso(): void
    {
        $cupon = $this->cupon(['codigo' => 'PIXEL10', 'valor' => 10]);

        $this->postJson(route('catalogo.checkout.store'), $this->datos('PIXEL10'))->assertCreated();

        $venta = Venta::where('origen', 'web')->latest('id')->firstOrFail();

        $this->assertSame($cupon->id, $venta->cupon_id);
        $this->assertSame('20.00', $venta->descuento_cupon);
        $this->assertSame('180.00', $venta->total);
        $this->assertSame(1, $cupon->fresh()->usos);
    }

    public function test_un_cupon_de_monto_fijo_descuenta_ese_monto(): void
    {
        $this->cupon(['codigo' => 'MENOS25', 'tipo' => Cupon::MONTO, 'valor' => 25]);

        $this->postJson(route('catalogo.checkout.store'), $this->datos('menos25'))->assertCreated();

        $venta = Venta::where('origen', 'web')->latest('id')->firstOrFail();

        $this->assertSame('25.00', $venta->descuento_cupon);
        $this->assertSame('175.00', $venta->total);
    }

    /**
     * T46 — regla de convivencia (canales excluyentes): el cupón es el único
     * descuento del pedido web. Un vendedor autenticado que compra en el
     * catálogo no suma su 10 % de rol al 10 % del cupón.
     */
    public function test_el_pedido_web_aplica_solo_el_cupon_aunque_el_usuario_tenga_rol(): void
    {
        $vendedor = User::where('email', 'vendedor@pixelstore.com')->firstOrFail();
        $this->actingAs($vendedor);

        $this->cupon(['codigo' => 'PIXEL10', 'valor' => 10]);

        $this->postJson(route('catalogo.checkout.store'), $this->datos('PIXEL10'))->assertCreated();

        $venta = Venta::where('origen', 'web')->latest('id')->firstOrFail();

        // 200 − 10 % = 180, una sola vez: sin el 10 % adicional del rol.
        $this->assertSame('180.00', $venta->total);
        $this->assertSame('20.00', $venta->descuento);
        $this->assertSame($venta->descuento, $venta->descuento_cupon);
        $this->assertNotNull($venta->cupon_id);
        $this->assertSame($vendedor->id, $venta->user_id);
    }

    public function test_el_cupon_se_combina_con_el_envio(): void
    {
        TarifaEnvio::create(['nombre' => 'Delivery', 'tipo' => TarifaEnvio::FIJA, 'monto' => 15, 'activo' => true]);
        $this->cupon(['codigo' => 'PIXEL10', 'valor' => 10]);

        $this->postJson(route('catalogo.checkout.store'), $this->datos('PIXEL10', 'delivery'))
            ->assertCreated();

        $venta = Venta::where('origen', 'web')->latest('id')->firstOrFail();

        $this->assertSame('15.00', $venta->costo_envio);
        $this->assertSame('195.00', $venta->total);
    }

    public function test_un_cupon_vencido_se_rechaza(): void
    {
        $cupon = $this->cupon([
            'codigo' => 'VIEJO',
            'vigente_hasta' => now()->subDay(),
        ]);

        $this->postJson(route('catalogo.checkout.store'), $this->datos('VIEJO'))
            ->assertStatus(422)
            ->assertJsonPath('message', 'Ese cupón venció.');

        $this->assertSame(0, Venta::where('origen', 'web')->count());
        $this->assertSame(0, $cupon->fresh()->usos);
    }

    public function test_un_cupon_agotado_se_rechaza(): void
    {
        $cupon = $this->cupon(['codigo' => 'ULTIMO', 'usos_maximos' => 1, 'usos' => 1]);

        $this->postJson(route('catalogo.checkout.store'), $this->datos('ULTIMO'))
            ->assertStatus(422)
            ->assertJsonPath('message', 'Ese cupón agotó sus usos.');

        $this->assertSame(0, Venta::where('origen', 'web')->count());
        $this->assertSame(1, $cupon->fresh()->usos);
    }

    public function test_un_cupon_inactivo_se_rechaza(): void
    {
        $this->cupon(['codigo' => 'OFF', 'activo' => false]);

        $this->postJson(route('catalogo.checkout.store'), $this->datos('OFF'))
            ->assertStatus(422)
            ->assertJsonPath('message', 'El cupón no existe o ya no está activo.');
    }

    public function test_un_cupon_de_monto_mayor_al_total_se_rechaza(): void
    {
        $this->cupon(['codigo' => 'GRATIS', 'tipo' => Cupon::MONTO, 'valor' => 500]);

        $this->postJson(route('catalogo.checkout.store'), $this->datos('GRATIS'))
            ->assertStatus(422)
            ->assertJsonPath('message', 'El descuento del cupón supera el total del pedido.');
    }

    public function test_un_cupon_por_debajo_del_monto_minimo_se_rechaza(): void
    {
        $this->cupon(['codigo' => 'DESDE300', 'valor' => 10, 'monto_minimo' => 300]);

        $this->postJson(route('catalogo.checkout.store'), $this->datos('DESDE300'))
            ->assertStatus(422)
            ->assertJsonPath('message', 'Ese cupón aplica desde Bs 300,00 de compra.');
    }

    public function test_la_vista_previa_del_cupon_devuelve_el_descuento(): void
    {
        $this->cupon(['codigo' => 'PIXEL10', 'valor' => 10]);

        $this->postJson(route('catalogo.checkout.cupon'), [
            'codigo' => 'pixel10',
            'subtotal' => 200,
        ])
            ->assertOk()
            ->assertJsonPath('codigo', 'PIXEL10')
            ->assertJsonPath('descuento', 20);

        $this->postJson(route('catalogo.checkout.cupon'), [
            'codigo' => 'NOEXISTE',
            'subtotal' => 200,
        ])->assertStatus(422);
    }

    /**
     * @param  array<string, mixed>  $datos
     */
    private function cupon(array $datos): Cupon
    {
        return Cupon::create($datos + [
            'tipo' => Cupon::PORCENTAJE,
            'valor' => 10,
            'activo' => true,
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function datos(string $cupon, string $tipoEntrega = 'retiro'): array
    {
        return [
            'items' => [
                ['producto_id' => $this->producto->id, 'cantidad' => 2],
            ],
            'nombre' => 'Ana Compradora',
            'nit_ci' => '7654321',
            'telefono' => '71234567',
            'email' => 'ana@example.com',
            'direccion' => 'Av. Siempre Viva 742',
            'tipo_entrega' => $tipoEntrega,
            'cupon' => $cupon,
            'operacion_id' => (string) Str::uuid(),
        ];
    }
}
