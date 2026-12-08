<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Categoria;
use App\Models\Producto;
use App\Models\TarifaEnvio;
use App\Models\User;
use App\Models\Venta;
use App\Services\CierreCajaService;
use App\Services\VentaService;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Str;
use Tests\TestCase;

/**
 * T23 — envío en el total del pedido.
 *
 * Retiro no cobra envío; delivery suma la tarifa vigente; sin tarifa el
 * checkout bloquea el delivery y no crea el pedido; el total con envío es el
 * mismo que entra al cierre de caja.
 */
class CheckoutEntregaTest extends TestCase
{
    use DatabaseTransactions;

    private User $admin;

    private Producto $producto;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RoleSeeder::class);

        $this->admin = User::where('email', 'admin@pixelstore.com')->firstOrFail();

        $categoria = Categoria::create(['nombre' => 'Categoría Entrega', 'tipo' => 'Componente']);

        $this->producto = Producto::create([
            'categoria_id' => $categoria->id,
            'nombre' => 'Notebook Entrega 14"',
            'precio_unitario' => 100,
            'stock' => 20,
            'umbral_alerta' => 1,
        ]);
    }

    public function test_retiro_en_tienda_no_cobra_envio(): void
    {
        $this->postJson(route('catalogo.checkout.store'), $this->datos('retiro'))
            ->assertCreated();

        $venta = Venta::where('origen', 'web')->latest('id')->firstOrFail();

        $this->assertSame('retiro', $venta->tipo_entrega);
        $this->assertSame('0.00', $venta->costo_envio);
        $this->assertSame('200.00', $venta->total);
    }

    public function test_delivery_suma_la_tarifa_fija_al_total(): void
    {
        $this->tarifa(['nombre' => 'Delivery estándar', 'tipo' => TarifaEnvio::FIJA, 'monto' => 15]);

        $this->postJson(route('catalogo.checkout.store'), $this->datos('delivery'))
            ->assertCreated();

        $venta = Venta::where('origen', 'web')->latest('id')->firstOrFail();

        $this->assertSame('delivery', $venta->tipo_entrega);
        $this->assertSame('15.00', $venta->costo_envio);
        $this->assertSame('215.00', $venta->total);
    }

    public function test_gratis_desde_monto_no_cobra_envio_al_superar_el_minimo(): void
    {
        $this->tarifa([
            'nombre' => 'Envío gratis',
            'tipo' => TarifaEnvio::GRATIS_DESDE,
            'monto' => 20,
            'monto_minimo' => 150,
        ]);

        $this->postJson(route('catalogo.checkout.store'), $this->datos('delivery'))
            ->assertCreated();

        $venta = Venta::where('origen', 'web')->latest('id')->firstOrFail();

        $this->assertSame('0.00', $venta->costo_envio);
        $this->assertSame('200.00', $venta->total);
    }

    public function test_delivery_sin_tarifa_configurada_se_bloquea(): void
    {
        $this->postJson(route('catalogo.checkout.store'), $this->datos('delivery'))
            ->assertStatus(422)
            ->assertJsonPath('code', 'entrega_no_disponible');

        $this->assertSame(0, Venta::where('origen', 'web')->count());
    }

    public function test_delivery_exige_direccion(): void
    {
        $this->tarifa(['nombre' => 'Delivery estándar', 'tipo' => TarifaEnvio::FIJA, 'monto' => 15]);

        $datos = $this->datos('delivery');
        $datos['direccion'] = '';

        $this->postJson(route('catalogo.checkout.store'), $datos)
            ->assertStatus(422)
            ->assertJsonValidationErrors('direccion');
    }

    public function test_el_cierre_de_caja_toma_el_total_con_envio(): void
    {
        $this->tarifa(['nombre' => 'Delivery estándar', 'tipo' => TarifaEnvio::FIJA, 'monto' => 15]);

        $this->postJson(route('catalogo.checkout.store'), $this->datos('delivery'))
            ->assertCreated();

        $venta = Venta::where('origen', 'web')->latest('id')->firstOrFail();

        app(VentaService::class)->pagarPedidoWeb($venta, $this->admin->id);

        $cierre = app(CierreCajaService::class)->calcularDelDia(now()->toDateString());

        $this->assertSame(215.0, $cierre['total_ventas']);
        $this->assertSame(215.0, (float) $venta->fresh()->total);
    }

    /**
     * @param  array<string, mixed>  $datos
     */
    private function tarifa(array $datos): TarifaEnvio
    {
        return TarifaEnvio::create($datos + ['activo' => true]);
    }

    /**
     * @return array<string, mixed>
     */
    private function datos(string $tipoEntrega): array
    {
        return [
            'items' => [
                ['producto_id' => $this->producto->id, 'cantidad' => 2],
            ],
            'nombre' => 'Ana Compradora',
            'nit_ci' => '7654321',
            'telefono' => '71234567',
            'email' => 'ana@example.com',
            'direccion' => 'Av. Siempre Viva 742, Sopocachi',
            'tipo_entrega' => $tipoEntrega,
            'operacion_id' => (string) Str::uuid(),
        ];
    }
}
