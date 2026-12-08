<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\ComprobantePago;
use App\Models\Venta;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * T06 / T42 — comprobante de transferencia subido por token.
 *
 * Lo que se fija acá: el archivo va al disco privado, solo se acepta en pedidos
 * web `Pendiente`, el token es la única credencial y un segundo envío reemplaza
 * al pendiente anterior.
 */
class ComprobantePagoTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
    }

    public function test_el_comprador_sube_un_pdf_y_queda_pendiente_en_el_disco_privado(): void
    {
        $venta = $this->crearPedido();

        $this->post($this->urlFormulario($venta), [
            'comprobante' => UploadedFile::fake()->create('transferencia.pdf', 120, 'application/pdf'),
        ])
            ->assertOk()
            ->assertSee('Comprobante recibido');

        $comprobante = $venta->comprobantes()->firstOrFail();

        $this->assertSame(ComprobantePago::PENDIENTE, $comprobante->estado);
        $this->assertSame('transferencia.pdf', $comprobante->nombre_original);
        Storage::disk('local')->assertExists($comprobante->archivo);
        $this->assertStringStartsWith('comprobantes/'.$venta->id.'/', $comprobante->archivo);
        // Subir el comprobante no acredita el pedido.
        $this->assertSame('Pendiente', $venta->fresh()->estado);
    }

    public function test_acepta_imagenes_jpg_y_png(): void
    {
        $venta = $this->crearPedido();

        $this->post($this->urlFormulario($venta), [
            'comprobante' => UploadedFile::fake()->image('captura.png'),
        ])->assertOk()->assertSee('Comprobante recibido');

        $this->assertDatabaseCount('comprobantes_pago', 1);
    }

    public function test_un_archivo_que_no_es_imagen_ni_pdf_no_se_acepta(): void
    {
        $venta = $this->crearPedido();

        $this->post($this->urlFormulario($venta), [
            'comprobante' => UploadedFile::fake()->create('notas.txt', 5, 'text/plain'),
        ])->assertSessionHasErrors('comprobante');

        $this->assertDatabaseCount('comprobantes_pago', 0);
    }

    public function test_un_archivo_de_mas_de_5_mb_no_se_acepta(): void
    {
        $venta = $this->crearPedido();

        $this->post($this->urlFormulario($venta), [
            'comprobante' => UploadedFile::fake()->create('enorme.pdf', 6144, 'application/pdf'),
        ])->assertSessionHasErrors('comprobante');

        $this->assertDatabaseCount('comprobantes_pago', 0);
    }

    public function test_sin_archivo_la_validacion_avisa(): void
    {
        $venta = $this->crearPedido();

        $this->post($this->urlFormulario($venta), [])
            ->assertSessionHasErrors('comprobante');
    }

    public function test_un_token_invalido_responde_404(): void
    {
        $venta = $this->crearPedido();

        $this->get(route('pedido.comprobante.form', ['venta' => $venta->id, 'token' => 'token-falso']))
            ->assertNotFound();

        $this->post(route('pedido.comprobante', ['venta' => $venta->id, 'token' => 'token-falso']), [
            'comprobante' => UploadedFile::fake()->create('transferencia.pdf', 10, 'application/pdf'),
        ])->assertNotFound();

        $this->assertDatabaseCount('comprobantes_pago', 0);
    }

    public function test_un_pedido_ya_pagado_no_admite_comprobantes(): void
    {
        $venta = $this->crearPedido('Pagado');

        $this->post($this->urlFormulario($venta), [
            'comprobante' => UploadedFile::fake()->create('transferencia.pdf', 10, 'application/pdf'),
        ])->assertOk()->assertSee('ya no admite comprobantes');

        $this->assertDatabaseCount('comprobantes_pago', 0);
    }

    public function test_un_pedido_del_pos_no_tiene_ruta_de_comprobante(): void
    {
        $venta = $this->crearPedido('Pendiente', 'pos');

        $this->get($this->urlFormulario($venta))->assertNotFound();
    }

    public function test_una_segunda_subida_reemplaza_al_comprobante_pendiente(): void
    {
        $venta = $this->crearPedido();

        $this->post($this->urlFormulario($venta), [
            'comprobante' => UploadedFile::fake()->create('primero.pdf', 10, 'application/pdf'),
        ])->assertOk();

        $this->post($this->urlFormulario($venta), [
            'comprobante' => UploadedFile::fake()->create('segundo.pdf', 10, 'application/pdf'),
        ])->assertOk();

        $comprobantes = $venta->comprobantes()->orderBy('id')->get();

        $this->assertCount(2, $comprobantes);
        $this->assertSame(ComprobantePago::RECHAZADO, $comprobantes[0]->estado);
        $this->assertSame('Reemplazado por una subida nueva del comprador.', $comprobantes[0]->motivo);
        $this->assertSame(ComprobantePago::PENDIENTE, $comprobantes[1]->estado);
        $this->assertSame('segundo.pdf', $comprobantes[1]->nombre_original);
    }

    public function test_el_panel_puede_descargar_el_comprobante(): void
    {
        $this->seed(RoleSeeder::class);
        $admin = \App\Models\User::where('email', 'admin@pixelstore.com')->firstOrFail();

        $venta = $this->crearPedido();

        $this->post($this->urlFormulario($venta), [
            'comprobante' => UploadedFile::fake()->create('transferencia.pdf', 10, 'application/pdf'),
        ])->assertOk();

        $comprobante = $venta->comprobantes()->firstOrFail();

        $this->actingAs($admin)
            ->get(route('admin.pedidos-web.comprobante', [$venta, $comprobante]))
            ->assertOk()
            ->assertDownload('transferencia.pdf');
    }

    public function test_un_rol_sin_permiso_de_ventas_no_descarga(): void
    {
        $this->seed(RoleSeeder::class);
        // Inventario no tiene 'ver ventas': es el rol más barato para probar el 403.
        $inventario = \App\Models\User::where('email', 'inventario@pixelstore.com')->firstOrFail();

        $venta = $this->crearPedido();

        $this->post($this->urlFormulario($venta), [
            'comprobante' => UploadedFile::fake()->create('transferencia.pdf', 10, 'application/pdf'),
        ])->assertOk();

        $comprobante = $venta->comprobantes()->firstOrFail();

        $this->actingAs($inventario)
            ->get(route('admin.pedidos-web.comprobante', [$venta, $comprobante]))
            ->assertForbidden();
    }

    private function urlFormulario(Venta $venta): string
    {
        return route('pedido.comprobante.form', [
            'venta' => $venta->id,
            'token' => $venta->token_confirmacion,
        ]);
    }

    private function crearPedido(string $estado = 'Pendiente', string $origen = 'web'): Venta
    {
        return Venta::create([
            'fecha' => now(),
            'total' => 100,
            'descuento' => 0,
            'descuento_porcentaje' => 0,
            'puntos_canjeados' => 0,
            'estado' => $estado,
            'origen' => $origen,
            'token_confirmacion' => bin2hex(random_bytes(24)),
        ]);
    }
}
