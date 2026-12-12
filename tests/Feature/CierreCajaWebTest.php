<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Exceptions\DomainException;
use App\Models\ComprobantePago;
use App\Models\Pago;
use App\Models\User;
use App\Models\Venta;
use App\Services\CierreCajaService;
use App\Services\ComprobantePagoService;
use App\Services\ConciliacionService;
use App\Services\ReporteService;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * T47 — un pedido cobrado deja `Pago`, y la caja se cierra por la fecha del pago.
 *
 * El caso que motivaba la tarea: el pedido se crea un día, el comprobante se
 * aprueba otro, y el dinero tiene que caer en el cierre del día en que entró.
 */
class CierreCajaWebTest extends TestCase
{
    use DatabaseTransactions;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
        $this->seed(RoleSeeder::class);

        $this->admin = User::where('email', 'admin@pixelstore.com')->firstOrFail();
    }

    public function test_un_comprobante_aprobado_deja_un_pago_de_transferencia(): void
    {
        $venta = $this->crearPedido(230);
        $comprobante = $this->comprobantePendiente($venta);

        app(ConciliacionService::class)->aprobar($comprobante, $this->admin->id);

        $pagos = Pago::where('venta_id', $venta->id)->get();

        $this->assertCount(1, $pagos);
        $this->assertSame('Transferencia', $pagos[0]->metodo);
        $this->assertSame('Completado', $pagos[0]->estado);
        $this->assertSame(230.0, (float) $pagos[0]->monto);
        $this->assertSame('COMPROBANTE-'.$comprobante->id, $pagos[0]->referencia);
    }

    public function test_una_doble_aprobacion_no_duplica_el_pago(): void
    {
        $venta = $this->crearPedido(230);
        $comprobante = $this->comprobantePendiente($venta);

        $conciliacion = app(ConciliacionService::class);
        $conciliacion->aprobar($comprobante, $this->admin->id);

        try {
            $conciliacion->aprobar($comprobante->fresh(), $this->admin->id);
        } catch (DomainException) {
            // Esperado: el comprobante ya fue revisado.
        }

        $this->assertSame(1, Pago::where('venta_id', $venta->id)->count());
    }

    public function test_un_pedido_creado_ayer_y_cobrado_hoy_entra_en_el_cierre_de_hoy(): void
    {
        $venta = $this->crearPedido(310, now()->subDay());
        $comprobante = $this->comprobantePendiente($venta);

        app(ConciliacionService::class)->aprobar($comprobante, $this->admin->id);

        $cierre = app(CierreCajaService::class);

        $hoy = $cierre->calcularDelDia(now()->toDateString());
        $ayer = $cierre->calcularDelDia(now()->subDay()->toDateString());

        $this->assertSame(310.0, $hoy['por_metodo']['Transferencia']);
        $this->assertSame(310.0, $hoy['total_ventas']);
        $this->assertSame(0.0, $ayer['por_metodo']['Transferencia']);
        $this->assertSame(0.0, $ayer['total_ventas']);
    }

    public function test_el_reporte_de_caja_lista_el_pedido_por_su_fecha_de_cobro(): void
    {
        $venta = $this->crearPedido(310, now()->subDay());
        $comprobante = $this->comprobantePendiente($venta);

        app(ConciliacionService::class)->aprobar($comprobante, $this->admin->id);

        $numero = '#'.str_pad((string) $venta->id, 6, '0', STR_PAD_LEFT);

        $hoy = $this->actingAs($this->admin)
            ->get(route('admin.caja.reporte', ['fecha' => now()->toDateString()]))
            ->assertOk()
            ->assertSee($numero)
            ->assertSee('Transferencia')
            ->assertSee('Total cobrado en la lista');

        // La tabla y el total del encabezado salen del mismo cálculo.
        $this->assertSame(310.0, $hoy->viewData('totalListado'));
        $this->assertSame(310.0, $hoy->viewData('resumen')['total_ventas']);
        $this->assertSame(
            $hoy->viewData('resumen')['total_ventas'],
            $hoy->viewData('totalListado')
        );

        // El día en que se creó el pedido no tiene cobros: no debe listarlo.
        $this->actingAs($this->admin)
            ->get(route('admin.caja.reporte', ['fecha' => now()->subDay()->toDateString()]))
            ->assertOk()
            ->assertDontSee($numero);
    }

    public function test_el_reporte_de_medios_de_pago_incluye_la_transferencia(): void
    {
        $venta = $this->crearPedido(310, now()->subDay());
        $comprobante = $this->comprobantePendiente($venta);

        app(ConciliacionService::class)->aprobar($comprobante, $this->admin->id);

        $filas = app(ReporteService::class)->metodosPagoMasUsados(
            now()->toDateString(),
            now()->toDateString()
        );

        $transferencia = collect($filas)->firstWhere('metodo', 'Transferencia');

        $this->assertNotNull($transferencia);
        $this->assertSame(1, $transferencia['cantidad']);
        $this->assertSame(310.0, $transferencia['total']);
    }

    public function test_marcar_pagado_desde_el_panel_deja_pago_en_efectivo(): void
    {
        $venta = $this->crearPedido(140);

        $this->actingAs($this->admin)
            ->post(route('admin.pedidos-web.pagar', $venta))
            ->assertSessionHas('success');

        $pago = Pago::where('venta_id', $venta->id)->firstOrFail();

        $this->assertSame('Efectivo', $pago->metodo);
        $this->assertSame('Completado', $pago->estado);
        $this->assertSame(140.0, (float) $pago->monto);
    }

    public function test_el_cobro_simulado_del_checkout_deja_pago_con_tarjeta(): void
    {
        $venta = $this->crearPedido(190);
        config(['pagos.modo' => 'simulado']);

        $this->post(route('pedido.pagar', [
            'venta' => $venta->id,
            'token' => $venta->token_confirmacion,
        ]))->assertOk();

        $pago = Pago::where('venta_id', $venta->id)->firstOrFail();

        $this->assertSame('Tarjeta', $pago->metodo);
        $this->assertSame('SIMULADO-'.$venta->id, $pago->referencia);
        $this->assertSame('Pagado', $venta->fresh()->estado);
    }

    public function test_el_comprobante_rechazado_no_deja_pago(): void
    {
        $venta = $this->crearPedido(230);
        $comprobante = $this->comprobantePendiente($venta);

        app(ConciliacionService::class)->rechazar($comprobante, $this->admin->id, 'Monto incorrecto.');

        $this->assertSame(0, Pago::where('venta_id', $venta->id)->count());
        $this->assertSame('Pendiente', $venta->fresh()->estado);
    }

    private function crearPedido(float $total, mixed $fecha = null): Venta
    {
        return Venta::create([
            'fecha' => $fecha ?? now(),
            'total' => $total,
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
