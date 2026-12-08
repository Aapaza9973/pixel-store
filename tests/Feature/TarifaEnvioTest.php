<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Exceptions\DomainException;
use App\Models\TarifaEnvio;
use App\Models\User;
use App\Services\EnvioService;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

/**
 * T45 — tarifas de envío configurables.
 *
 * CRUD con policy y permisos propios, y la resolución del costo: retiro 0,
 * zona por dirección, fija y gratis desde monto.
 */
class TarifaEnvioTest extends TestCase
{
    use DatabaseTransactions;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RoleSeeder::class);
        $this->admin = User::where('email', 'admin@pixelstore.com')->firstOrFail();
    }

    public function test_admin_ve_el_listado_de_tarifas(): void
    {
        $this->tarifa(['nombre' => 'Delivery estándar', 'tipo' => TarifaEnvio::FIJA, 'monto' => 15]);

        $this->actingAs($this->admin)
            ->get(route('admin.tarifas-envio.index'))
            ->assertOk()
            ->assertSee('Delivery estándar')
            ->assertSee('Fija');
    }

    public function test_admin_crea_una_tarifa_por_zona(): void
    {
        $this->actingAs($this->admin)
            ->post(route('admin.tarifas-envio.store'), [
                'nombre' => 'Delivery El Alto',
                'tipo' => TarifaEnvio::ZONA,
                'monto' => 25,
                'zona' => 'El Alto',
                'activo' => '1',
            ])
            ->assertRedirect(route('admin.tarifas-envio.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('tarifas_envio', [
            'nombre' => 'Delivery El Alto',
            'tipo' => 'zona',
            'zona' => 'El Alto',
            'activo' => true,
        ]);
    }

    public function test_gratis_desde_exige_monto_minimo(): void
    {
        $this->actingAs($this->admin)
            ->post(route('admin.tarifas-envio.store'), [
                'nombre' => 'Envío gratis',
                'tipo' => TarifaEnvio::GRATIS_DESDE,
                'monto' => 20,
            ])
            ->assertSessionHasErrors('monto_minimo');

        $this->assertDatabaseMissing('tarifas_envio', ['nombre' => 'Envío gratis']);
    }

    public function test_zona_exige_el_nombre_de_la_zona(): void
    {
        $this->actingAs($this->admin)
            ->post(route('admin.tarifas-envio.store'), [
                'nombre' => 'Delivery zona',
                'tipo' => TarifaEnvio::ZONA,
                'monto' => 20,
            ])
            ->assertSessionHasErrors('zona');
    }

    public function test_un_rol_sin_permiso_recibe_403(): void
    {
        $cajero = User::where('email', 'cajero@pixelstore.com')->firstOrFail();

        $this->actingAs($cajero)
            ->get(route('admin.tarifas-envio.index'))
            ->assertForbidden();

        $this->actingAs($cajero)
            ->post(route('admin.tarifas-envio.store'), [
                'nombre' => 'Delivery pirata',
                'tipo' => TarifaEnvio::FIJA,
                'monto' => 1,
            ])
            ->assertForbidden();
    }

    public function test_retiro_es_siempre_gratis_aunque_no_haya_tarifas(): void
    {
        $this->assertSame(0.0, app(EnvioService::class)->costo('retiro', null, 500));
    }

    public function test_el_delivery_sin_tarifas_lanza_un_error_de_negocio(): void
    {
        $this->expectException(DomainException::class);

        app(EnvioService::class)->costo('delivery', 'Av. Arce 123', 200);
    }

    public function test_la_zona_se_resuelve_por_la_direccion(): void
    {
        $this->tarifa(['nombre' => 'Fija', 'tipo' => TarifaEnvio::FIJA, 'monto' => 10]);
        $this->tarifa(['nombre' => 'El Alto', 'tipo' => TarifaEnvio::ZONA, 'monto' => 25, 'zona' => 'El Alto']);

        $envios = app(EnvioService::class);

        $this->assertSame(25.0, $envios->costo('delivery', 'Zona 16 de Julio, El Alto', 100));
        $this->assertSame(10.0, $envios->costo('delivery', 'Av. Arce 123, La Paz', 100));
    }

    public function test_gratis_desde_cobra_el_monto_hasta_el_minimo(): void
    {
        $this->tarifa([
            'nombre' => 'Gratis desde 300',
            'tipo' => TarifaEnvio::GRATIS_DESDE,
            'monto' => 20,
            'monto_minimo' => 300,
        ]);

        $envios = app(EnvioService::class);

        $this->assertSame(20.0, $envios->costo('delivery', 'Av. Arce 123', 299.99));
        $this->assertSame(0.0, $envios->costo('delivery', 'Av. Arce 123', 300));
    }

    /**
     * @param  array<string, mixed>  $datos
     */
    private function tarifa(array $datos): TarifaEnvio
    {
        return TarifaEnvio::create($datos + ['activo' => true]);
    }
}
