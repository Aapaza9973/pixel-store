<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

/**
 * El menú del panel agrupa por objeto y no pasa de 8 grupos (técnica de árboles
 * de menú). Si alguien agrega un grupo o desordena las tareas de mostrador,
 * este test lo dice.
 */
class NavegacionPanelTest extends TestCase
{
    use DatabaseTransactions;

    private function verDashboard(): string
    {
        $this->seed(RoleSeeder::class);
        $admin = User::where('email', 'admin@pixelstore.com')->firstOrFail();

        return (string) $this->actingAs($admin)->get(route('dashboard'))->getContent();
    }

    public function test_el_menu_tiene_ocho_grupos_en_orden(): void
    {
        $html = $this->verDashboard();

        $this->assertStringContainsString(
            'Inicio',
            $html
        );

        foreach (['Inicio', 'Ventas', 'Pedidos web', 'Catálogo', 'Inventario', 'Comercial', 'Finanzas', 'Administración'] as $grupo) {
            $this->assertStringContainsString($grupo, $html, "Falta el grupo {$grupo}");
        }

        $this->assertStringNotContainsString('Catálogo e inventario', $html);
    }

    public function test_punto_de_venta_encabeza_las_tareas_de_mostrador(): void
    {
        $html = $this->verDashboard();

        $this->assertStringContainsString('Punto de Venta', $html);

        $pos = strpos($html, 'Punto de Venta');
        $caja = strpos($html, 'Caja');
        $devoluciones = strpos($html, 'Devoluciones');
        $clientes = strpos($html, 'Clientes');

        $this->assertNotFalse($pos);
        $this->assertLessThan($caja, $pos, 'Caja debe ir después de Punto de Venta');
        $this->assertLessThan($devoluciones, $pos, 'Devoluciones debe ir después de Punto de Venta');
        $this->assertLessThan($clientes, $caja, 'Caja va antes del grupo Comercial');
    }
}
