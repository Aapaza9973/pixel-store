<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\ComprobantePago;
use App\Models\Ingreso;
use App\Models\LogAuditoria;
use App\Models\User;
use App\Models\Venta;
use App\Services\ComprobantePagoService;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * T08 — conciliación desde el detalle del pedido web.
 *
 * Cubre lo que ve el operador: el botón Aprobar acredita, el modal de Rechazar
 * exige motivo y deja el pedido pendiente, y sin `editar ventas` ambas rutas
 * responden 403.
 */
class ConciliacionPanelTest extends TestCase
{
    use DatabaseTransactions;

    private User $admin;

    private Venta $venta;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
        $this->seed(RoleSeeder::class);

        $this->admin = User::where('email', 'admin@pixelstore.com')->firstOrFail();
        $this->venta = Venta::create([
            'fecha' => now(),
            'total' => 180,
            'descuento' => 0,
            'descuento_porcentaje' => 0,
            'puntos_canjeados' => 0,
            'estado' => 'Pendiente',
            'origen' => 'web',
            'token_confirmacion' => bin2hex(random_bytes(24)),
        ]);
    }

    public function test_el_detalle_muestra_los_botones_de_conciliacion(): void
    {
        $this->comprobantePendiente();

        $this->actingAs($this->admin)
            ->get(route('admin.pedidos-web.show', $this->venta))
            ->assertOk()
            ->assertSee('Aprobar')
            ->assertSee('Rechazar')
            ->assertSee('Motivo del rechazo');
    }

    public function test_aprobar_desde_el_panel_acredita_el_pedido(): void
    {
        $comprobante = $this->comprobantePendiente();

        $this->actingAs($this->admin)
            ->post(route('admin.pedidos-web.comprobante.aprobar', [$this->venta, $comprobante]))
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertSame(ComprobantePago::APROBADO, $comprobante->fresh()->estado);
        $this->assertSame('Pagado', $this->venta->fresh()->estado);
        $this->assertSame(1, Ingreso::where('venta_id', $this->venta->id)->count());
    }

    public function test_una_segunda_aprobacion_por_http_no_duplica_el_ingreso(): void
    {
        $comprobante = $this->comprobantePendiente();
        $url = route('admin.pedidos-web.comprobante.aprobar', [$this->venta, $comprobante]);

        $this->actingAs($this->admin)->post($url)->assertSessionHas('success');
        $this->actingAs($this->admin)->post($url)->assertSessionHas('error');

        $this->assertSame(1, Ingreso::where('venta_id', $this->venta->id)->count());
        $this->assertSame(1, LogAuditoria::where('accion', 'aprobar_comprobante')->count());
    }

    public function test_rechazar_con_motivo_deja_el_pedido_pendiente(): void
    {
        $comprobante = $this->comprobantePendiente();

        $this->actingAs($this->admin)
            ->post(route('admin.pedidos-web.comprobante.rechazar', [$this->venta, $comprobante]), [
                'motivo' => 'El comprobante es de otra cuenta.',
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $rechazado = $comprobante->fresh();

        $this->assertSame(ComprobantePago::RECHAZADO, $rechazado->estado);
        $this->assertSame('El comprobante es de otra cuenta.', $rechazado->motivo);
        $this->assertSame('Pendiente', $this->venta->fresh()->estado);
        $this->assertSame(0, Ingreso::where('venta_id', $this->venta->id)->count());
    }

    public function test_rechazar_sin_motivo_falla_la_validacion(): void
    {
        $comprobante = $this->comprobantePendiente();

        $this->actingAs($this->admin)
            ->post(route('admin.pedidos-web.comprobante.rechazar', [$this->venta, $comprobante]), [
                'motivo' => '',
            ])
            ->assertSessionHasErrors('motivo');

        $this->assertSame(ComprobantePago::PENDIENTE, $comprobante->fresh()->estado);
        $this->assertSame(0, LogAuditoria::where('accion', 'rechazar_comprobante')->count());
    }

    public function test_un_rol_sin_editar_ventas_no_puede_conciliar(): void
    {
        $inventario = User::where('email', 'inventario@pixelstore.com')->firstOrFail();
        $comprobante = $this->comprobantePendiente();

        $this->actingAs($inventario)
            ->post(route('admin.pedidos-web.comprobante.aprobar', [$this->venta, $comprobante]))
            ->assertForbidden();

        $this->actingAs($inventario)
            ->post(route('admin.pedidos-web.comprobante.rechazar', [$this->venta, $comprobante]), [
                'motivo' => 'Sin permiso.',
            ])
            ->assertForbidden();

        $this->assertSame(ComprobantePago::PENDIENTE, $comprobante->fresh()->estado);
    }

    public function test_un_comprobante_de_otro_pedido_responde_404(): void
    {
        $comprobante = $this->comprobantePendiente();

        $otro = Venta::create([
            'fecha' => now(),
            'total' => 90,
            'descuento' => 0,
            'descuento_porcentaje' => 0,
            'puntos_canjeados' => 0,
            'estado' => 'Pendiente',
            'origen' => 'web',
            'token_confirmacion' => bin2hex(random_bytes(24)),
        ]);

        $this->actingAs($this->admin)
            ->post(route('admin.pedidos-web.comprobante.aprobar', [$otro, $comprobante]))
            ->assertNotFound();

        $this->assertSame(ComprobantePago::PENDIENTE, $comprobante->fresh()->estado);
    }

    private function comprobantePendiente(): ComprobantePago
    {
        return app(ComprobantePagoService::class)->registrar(
            $this->venta,
            UploadedFile::fake()->create('transferencia.pdf', 30, 'application/pdf')
        );
    }
}
