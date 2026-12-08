<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Exceptions\DomainException;
use App\Models\ComprobantePago;
use App\Models\Ingreso;
use App\Models\LogAuditoria;
use App\Models\User;
use App\Models\Venta;
use App\Services\ComprobantePagoService;
use App\Services\ConciliacionService;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * T07 / T09 — conciliación del comprobante de transferencia.
 *
 * Fija las dos garantías del gate G11: aprobar dos veces no acredita dos veces y
 * rechazar deja el pedido en `Pendiente` con el motivo a la vista.
 */
class ConciliacionComprobanteTest extends TestCase
{
    use DatabaseTransactions;

    private User $admin;

    private Venta $venta;

    private ConciliacionService $conciliacion;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
        $this->seed(RoleSeeder::class);

        $this->admin = User::where('email', 'admin@pixelstore.com')->firstOrFail();
        $this->venta = Venta::create([
            'fecha' => now(),
            'total' => 250,
            'descuento' => 0,
            'descuento_porcentaje' => 0,
            'puntos_canjeados' => 0,
            'estado' => 'Pendiente',
            'origen' => 'web',
            'token_confirmacion' => bin2hex(random_bytes(24)),
        ]);

        $this->conciliacion = app(ConciliacionService::class);
    }

    public function test_aprobar_acredita_el_pedido_y_deja_auditoria(): void
    {
        $comprobante = $this->comprobantePendiente();

        $aprobado = $this->conciliacion->aprobar($comprobante, $this->admin->id);

        $this->assertSame(ComprobantePago::APROBADO, $aprobado->estado);
        $this->assertSame($this->admin->id, $aprobado->aprobado_por);
        $this->assertNotNull($aprobado->aprobado_en);
        $this->assertNull($aprobado->motivo);

        $this->assertSame('Pagado', $this->venta->fresh()->estado);
        $this->assertDatabaseHas('ingresos', ['venta_id' => $this->venta->id, 'monto' => 250]);
        $this->assertSame(1, Ingreso::where('venta_id', $this->venta->id)->count());

        $log = LogAuditoria::where('accion', 'aprobar_comprobante')->firstOrFail();
        $this->assertSame(ComprobantePago::class, $log->modelo);
        $this->assertSame($comprobante->id, $log->modelo_id);
        $this->assertSame($this->admin->id, $log->user_id);
        $this->assertSame('Pendiente', $log->datos_anteriores['estado']);
        $this->assertSame('Aprobado', $log->datos_nuevos['estado']);
    }

    public function test_no_se_puede_aprobar_dos_veces_el_mismo_comprobante(): void
    {
        $comprobante = $this->comprobantePendiente();

        $this->conciliacion->aprobar($comprobante, $this->admin->id);

        try {
            $this->conciliacion->aprobar($comprobante->fresh(), $this->admin->id);
            $this->fail('La segunda aprobación debía fallar.');
        } catch (DomainException $e) {
            $this->assertStringContainsString('ya fue revisado', $e->getUserMessage());
        }

        // Un pedido cobrado una sola vez: un solo ingreso y una sola auditoría.
        $this->assertSame(1, Ingreso::where('venta_id', $this->venta->id)->count());
        $this->assertSame(1, LogAuditoria::where('accion', 'aprobar_comprobante')->count());
        $this->assertSame(ComprobantePago::APROBADO, $comprobante->fresh()->estado);
    }

    public function test_rechazar_devuelve_el_pedido_a_pendiente_con_motivo(): void
    {
        $comprobante = $this->comprobantePendiente();

        $rechazado = $this->conciliacion->rechazar(
            $comprobante,
            $this->admin->id,
            'El monto no coincide con el total del pedido.'
        );

        $this->assertSame(ComprobantePago::RECHAZADO, $rechazado->estado);
        $this->assertSame('El monto no coincide con el total del pedido.', $rechazado->motivo);
        $this->assertSame($this->admin->id, $rechazado->aprobado_por);
        $this->assertNotNull($rechazado->aprobado_en);

        $this->assertSame('Pendiente', $this->venta->fresh()->estado);
        $this->assertSame(0, Ingreso::where('venta_id', $this->venta->id)->count());

        $log = LogAuditoria::where('accion', 'rechazar_comprobante')->firstOrFail();
        $this->assertSame($comprobante->id, $log->modelo_id);
        $this->assertSame('El monto no coincide con el total del pedido.', $log->datos_nuevos['motivo']);
        $this->assertSame('Pendiente', $log->datos_nuevos['venta_estado']);
    }

    public function test_rechazar_sin_motivo_no_toca_nada(): void
    {
        $comprobante = $this->comprobantePendiente();

        try {
            $this->conciliacion->rechazar($comprobante, $this->admin->id, '   ');
            $this->fail('El rechazo sin motivo debía fallar.');
        } catch (DomainException $e) {
            $this->assertStringContainsString('motivo', $e->getUserMessage());
        }

        $this->assertSame(ComprobantePago::PENDIENTE, $comprobante->fresh()->estado);
        $this->assertSame(0, LogAuditoria::where('accion', 'rechazar_comprobante')->count());
    }

    public function test_no_se_puede_rechazar_un_comprobante_ya_aprobado(): void
    {
        $comprobante = $this->comprobantePendiente();

        $this->conciliacion->aprobar($comprobante, $this->admin->id);

        $this->expectException(DomainException::class);

        $this->conciliacion->rechazar($comprobante->fresh(), $this->admin->id, 'Llegó tarde.');
    }

    public function test_no_se_puede_rechazar_el_comprobante_de_un_pedido_pagado(): void
    {
        $comprobante = $this->comprobantePendiente();
        $this->venta->update(['estado' => 'Pagado']);

        try {
            $this->conciliacion->rechazar($comprobante, $this->admin->id, 'Comprobante ilegible.');
            $this->fail('No se debe rechazar el comprobante de un pedido pagado.');
        } catch (DomainException $e) {
            $this->assertStringContainsString('ya está pagado', $e->getUserMessage());
        }

        $this->assertSame('Pagado', $this->venta->fresh()->estado);
        $this->assertSame(ComprobantePago::PENDIENTE, $comprobante->fresh()->estado);
    }

    public function test_tras_un_rechazo_el_comprador_puede_subir_otro_comprobante(): void
    {
        $primero = $this->comprobantePendiente();

        $this->conciliacion->rechazar($primero, $this->admin->id, 'La foto está borrosa.');

        $segundo = app(ComprobantePagoService::class)->registrar(
            $this->venta->fresh(),
            UploadedFile::fake()->create('segundo-intento.pdf', 20, 'application/pdf')
        );

        $this->assertSame(ComprobantePago::PENDIENTE, $segundo->estado);
        $this->assertSame(ComprobantePago::RECHAZADO, $primero->fresh()->estado);
        $this->assertSame('Pendiente', $this->venta->fresh()->estado);
        $this->assertSame(2, $this->venta->comprobantes()->count());
    }

    private function comprobantePendiente(): ComprobantePago
    {
        return app(ComprobantePagoService::class)->registrar(
            $this->venta,
            UploadedFile::fake()->create('transferencia.pdf', 40, 'application/pdf')
        );
    }
}
