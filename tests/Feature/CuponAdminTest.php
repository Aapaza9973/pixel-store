<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Cupon;
use App\Models\User;
use App\Models\Venta;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

/**
 * T46 — CRUD de cupones con policy y permisos propios.
 */
class CuponAdminTest extends TestCase
{
    use DatabaseTransactions;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RoleSeeder::class);
        $this->admin = User::where('email', 'admin@pixelstore.com')->firstOrFail();
    }

    public function test_admin_ve_el_listado_de_cupones(): void
    {
        Cupon::create(['codigo' => 'PIXEL10', 'tipo' => Cupon::PORCENTAJE, 'valor' => 10, 'activo' => true]);

        $this->actingAs($this->admin)
            ->get(route('admin.cupones.index'))
            ->assertOk()
            ->assertSee('PIXEL10')
            ->assertSee('10 %');
    }

    public function test_admin_crea_un_cupon_y_el_codigo_se_normaliza(): void
    {
        $this->actingAs($this->admin)
            ->post(route('admin.cupones.store'), [
                'codigo' => 'pixel10',
                'tipo' => Cupon::PORCENTAJE,
                'valor' => 10,
                'monto_minimo' => 100,
                'usos_maximos' => 50,
                'activo' => '1',
            ])
            ->assertRedirect(route('admin.cupones.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('cupones', [
            'codigo' => 'PIXEL10',
            'tipo' => 'porcentaje',
            'monto_minimo' => 100,
            'usos_maximos' => 50,
            'activo' => true,
        ]);
    }

    public function test_el_codigo_no_se_repite(): void
    {
        Cupon::create(['codigo' => 'PIXEL10', 'tipo' => Cupon::PORCENTAJE, 'valor' => 10, 'activo' => true]);

        $this->actingAs($this->admin)
            ->post(route('admin.cupones.store'), [
                'codigo' => 'PIXEL10',
                'tipo' => Cupon::PORCENTAJE,
                'valor' => 15,
            ])
            ->assertSessionHasErrors('codigo');
    }

    public function test_un_porcentaje_mayor_a_cien_se_rechaza(): void
    {
        $this->actingAs($this->admin)
            ->post(route('admin.cupones.store'), [
                'codigo' => 'TODOGRATIS',
                'tipo' => Cupon::PORCENTAJE,
                'valor' => 150,
            ])
            ->assertSessionHasErrors('valor');
    }

    public function test_admin_edita_y_desactiva_un_cupon(): void
    {
        $cupon = Cupon::create(['codigo' => 'PIXEL10', 'tipo' => Cupon::PORCENTAJE, 'valor' => 10, 'activo' => true]);

        $this->actingAs($this->admin)
            ->put(route('admin.cupones.update', $cupon), [
                'codigo' => 'PIXEL10',
                'tipo' => Cupon::PORCENTAJE,
                'valor' => 12,
            ])
            ->assertRedirect(route('admin.cupones.index'))
            ->assertSessionHas('success');

        $cupon->refresh();

        $this->assertSame('12.00', $cupon->valor);
        $this->assertFalse($cupon->activo);
    }

    public function test_admin_elimina_un_cupon_sin_ventas(): void
    {
        $cupon = Cupon::create(['codigo' => 'TEMPORAL', 'tipo' => Cupon::MONTO, 'valor' => 10, 'activo' => true]);

        $this->actingAs($this->admin)
            ->delete(route('admin.cupones.destroy', $cupon))
            ->assertRedirect(route('admin.cupones.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseMissing('cupones', ['id' => $cupon->id]);
    }

    public function test_un_cupon_usado_en_ventas_no_se_elimina(): void
    {
        $cupon = Cupon::create(['codigo' => 'USADO', 'tipo' => Cupon::MONTO, 'valor' => 10, 'activo' => true]);

        Venta::create([
            'fecha' => now(),
            'total' => 90,
            'descuento' => 10,
            'descuento_porcentaje' => 10,
            'descuento_cupon' => 10,
            'cupon_id' => $cupon->id,
            'puntos_canjeados' => 0,
            'estado' => 'Pendiente',
            'origen' => 'web',
            'token_confirmacion' => bin2hex(random_bytes(24)),
        ]);

        $this->actingAs($this->admin)
            ->delete(route('admin.cupones.destroy', $cupon))
            ->assertRedirect(route('admin.cupones.index'))
            ->assertSessionHas('error');

        $this->assertDatabaseHas('cupones', ['id' => $cupon->id]);
    }

    public function test_un_rol_sin_permiso_recibe_403(): void
    {
        $cajero = User::where('email', 'cajero@pixelstore.com')->firstOrFail();
        $cupon = Cupon::create(['codigo' => 'PIXEL10', 'tipo' => Cupon::PORCENTAJE, 'valor' => 10, 'activo' => true]);

        $this->actingAs($cajero)->get(route('admin.cupones.index'))->assertForbidden();

        $this->actingAs($cajero)
            ->post(route('admin.cupones.store'), [
                'codigo' => 'PIRATA',
                'tipo' => Cupon::PORCENTAJE,
                'valor' => 5,
            ])
            ->assertForbidden();

        $this->actingAs($cajero)
            ->put(route('admin.cupones.update', $cupon), [
                'codigo' => 'PIXEL10',
                'tipo' => Cupon::PORCENTAJE,
                'valor' => 5,
            ])
            ->assertForbidden();
    }
}
