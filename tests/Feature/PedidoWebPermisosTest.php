<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\ComprobantePago;
use App\Models\User;
use App\Models\Venta;
use App\Services\ComprobantePagoService;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * T48 — permisos propios de los pedidos web.
 *
 * La bandeja y el detalle usan `ver pedidos`, aprobar/rechazar/cobrar usan
 * `confirmar pedidos` y cancelar usa `cancelar pedidos` (matriz de `docs/04`:
 * el Vendedor confirma pero no cancela; Cajero e Inventario no entran).
 */
class PedidoWebPermisosTest extends TestCase
{
    use DatabaseTransactions;

    private User $admin;

    private User $vendedor;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
        $this->seed(RoleSeeder::class);

        $this->admin = User::where('email', 'admin@pixelstore.com')->firstOrFail();
        $this->vendedor = User::where('email', 'vendedor@pixelstore.com')->firstOrFail();
    }

    public function test_el_vendedor_entra_a_la_bandeja_con_ver_pedidos(): void
    {
        $pedido = $this->pedidoPendiente();

        $this->actingAs($this->vendedor)
            ->get(route('admin.pedidos-web.index'))
            ->assertOk()
            ->assertSee('Pedidos web');

        $this->actingAs($this->vendedor)
            ->get(route('admin.pedidos-web.show', $pedido))
            ->assertOk();
    }

    public function test_el_vendedor_aprueba_un_comprobante_con_confirmar_pedidos(): void
    {
        $pedido = $this->pedidoPendiente();
        $comprobante = $this->comprobantePendiente($pedido);

        $this->actingAs($this->vendedor)
            ->post(route('admin.pedidos-web.comprobante.aprobar', [$pedido, $comprobante]))
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertSame(ComprobantePago::APROBADO, $comprobante->fresh()->estado);
        $this->assertSame('Pagado', $pedido->fresh()->estado);
    }

    public function test_el_vendedor_rechaza_un_comprobante_con_confirmar_pedidos(): void
    {
        $pedido = $this->pedidoPendiente();
        $comprobante = $this->comprobantePendiente($pedido);

        $this->actingAs($this->vendedor)
            ->post(route('admin.pedidos-web.comprobante.rechazar', [$pedido, $comprobante]), [
                'motivo' => 'El monto no coincide con el pedido.',
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertSame(ComprobantePago::RECHAZADO, $comprobante->fresh()->estado);
        $this->assertSame('Pendiente', $pedido->fresh()->estado);
    }

    public function test_el_vendedor_no_puede_cancelar_un_pedido(): void
    {
        $pedido = $this->pedidoPendiente();

        $this->actingAs($this->vendedor)
            ->post(route('admin.pedidos-web.cancelar', $pedido))
            ->assertForbidden();

        $this->assertSame('Pendiente', $pedido->fresh()->estado);
    }

    public function test_cajero_e_inventario_reciben_403_en_pedidos_web(): void
    {
        $pedido = $this->pedidoPendiente();
        $comprobante = $this->comprobantePendiente($pedido);

        foreach (['cajero@pixelstore.com', 'inventario@pixelstore.com'] as $email) {
            $usuario = User::where('email', $email)->firstOrFail();

            $this->actingAs($usuario)
                ->get(route('admin.pedidos-web.index'))
                ->assertForbidden();

            $this->actingAs($usuario)
                ->get(route('admin.pedidos-web.show', $pedido))
                ->assertForbidden();

            $this->actingAs($usuario)
                ->post(route('admin.pedidos-web.pagar', $pedido))
                ->assertForbidden();

            $this->actingAs($usuario)
                ->post(route('admin.pedidos-web.comprobante.aprobar', [$pedido, $comprobante]))
                ->assertForbidden();

            $this->actingAs($usuario)
                ->post(route('admin.pedidos-web.cancelar', $pedido))
                ->assertForbidden();
        }

        $this->assertSame('Pendiente', $pedido->fresh()->estado);
        $this->assertSame(ComprobantePago::PENDIENTE, $comprobante->fresh()->estado);
    }

    public function test_los_botones_del_panel_respetan_los_permisos(): void
    {
        $pedido = $this->pedidoPendiente();

        $this->actingAs($this->vendedor)
            ->get(route('admin.pedidos-web.show', $pedido))
            ->assertOk()
            ->assertSee('Marcar como pagado')
            ->assertDontSee('Cancelar pedido');

        $this->actingAs($this->admin)
            ->get(route('admin.pedidos-web.show', $pedido))
            ->assertOk()
            ->assertSee('Marcar como pagado')
            ->assertSee('Cancelar pedido');
    }

    private function pedidoPendiente(): Venta
    {
        return Venta::create([
            'fecha' => now(),
            'total' => 120,
            'descuento' => 0,
            'descuento_porcentaje' => 0,
            'puntos_canjeados' => 0,
            'estado' => 'Pendiente',
            'origen' => 'web',
            'token_confirmacion' => bin2hex(random_bytes(24)),
        ]);
    }

    private function comprobantePendiente(Venta $venta): ComprobantePago
    {
        return app(ComprobantePagoService::class)->registrar(
            $venta,
            UploadedFile::fake()->create('transferencia.pdf', 30, 'application/pdf')
        );
    }
}
