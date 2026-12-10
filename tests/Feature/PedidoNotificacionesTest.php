<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Mail\PagoAprobado;
use App\Mail\PagoRechazado;
use App\Mail\PedidoCancelado;
use App\Mail\PedidoNuevoInterno;
use App\Mail\PedidoPorExpirar;
use App\Models\Categoria;
use App\Models\ComprobantePago;
use App\Models\Producto;
use App\Models\User;
use App\Models\Venta;
use App\Services\ComprobantePagoService;
use App\Services\ConciliacionService;
use App\Services\VentaService;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;
use Tests\TestCase;

/**
 * T13/T43 — correos de posventa.
 *
 * Cinco disparadores: pago aprobado, pago rechazado, pedido cancelado (panel,
 * comprador y `pedidos:expirar`), recordatorio por vencer y aviso interno. El
 * recordatorio sale una sola vez y un SMTP caído no revierte la transición.
 */
class PedidoNotificacionesTest extends TestCase
{
    use DatabaseTransactions;

    private User $admin;

    private Producto $producto;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
        Mail::fake();
        $this->seed(RoleSeeder::class);

        $this->admin = User::where('email', 'admin@pixelstore.com')->firstOrFail();

        $categoria = Categoria::create(['nombre' => 'Categoría Correos', 'tipo' => 'Componente']);

        $this->producto = Producto::create([
            'categoria_id' => $categoria->id,
            'nombre' => 'Monitor Correos 24"',
            'precio_unitario' => 100,
            'stock' => 20,
            'umbral_alerta' => 1,
        ]);
    }

    public function test_el_checkout_avisa_al_equipo_en_el_destinatario_configurado(): void
    {
        config(['mail.pedidos.destinatario' => 'equipo@pixelstore.com']);

        $this->postJson(route('catalogo.checkout.store'), $this->datosCheckout())->assertCreated();

        Mail::assertSent(PedidoNuevoInterno::class, function (PedidoNuevoInterno $mail): bool {
            return $mail->hasTo('equipo@pixelstore.com');
        });
    }

    public function test_aprobar_el_comprobante_avisa_al_comprador(): void
    {
        $venta = $this->pedido();
        $comprobante = $this->comprobante($venta);

        app(ConciliacionService::class)->aprobar($comprobante, $this->admin->id);

        $this->assertSame('Pagado', $venta->fresh()->estado);

        // El correo va a la cola: se verifica encolado, no enviado.
        Mail::assertQueued(PagoAprobado::class, function (PagoAprobado $mail) use ($venta): bool {
            // El comprobante del pedido va adjunto en PDF.
            $adjuntos = $mail->attachments();

            return $mail->hasTo('ana@example.com')
                && $mail->venta->id === $venta->id
                && count($adjuntos) === 1
                && str_contains($mail->render(), 'Adjuntamos tu comprobante de pago en PDF');
        });
    }

    public function test_el_cobro_desde_el_panel_tambien_manda_el_comprobante(): void
    {
        $venta = $this->pedido();

        $this->actingAs($this->admin)
            ->post(route('admin.pedidos-web.pagar', $venta))
            ->assertRedirect();

        $this->assertSame('Pagado', $venta->fresh()->estado);

        Mail::assertQueued(PagoAprobado::class, function (PagoAprobado $mail) use ($venta): bool {
            return $mail->hasTo('ana@example.com')
                && $mail->venta->id === $venta->id
                && count($mail->attachments()) === 1;
        });
    }

    public function test_rechazar_el_comprobante_avisa_el_motivo_al_comprador(): void
    {
        $venta = $this->pedido();
        $comprobante = $this->comprobante($venta);

        app(ConciliacionService::class)->rechazar($comprobante, $this->admin->id, 'El monto no coincide.');

        Mail::assertSent(PagoRechazado::class, function (PagoRechazado $mail): bool {
            return $mail->hasTo('ana@example.com') && $mail->motivo === 'El monto no coincide.';
        });
    }

    public function test_las_tres_formas_de_cancelar_envian_el_mismo_correo(): void
    {
        // 1. Panel interno.
        $this->actingAs($this->admin)
            ->post(route('admin.pedidos-web.cancelar', $this->pedido()))
            ->assertRedirect();

        // 2. Enlace del comprador.
        $delComprador = $this->pedido();
        $this->get(route('pedido.cancelar', [
            'venta' => $delComprador->id,
            'token' => $delComprador->token_confirmacion,
        ]))->assertOk();

        // 3. Vencimiento automático.
        $vencido = $this->pedido();
        $vencido->forceFill(['created_at' => now()->subHours(30)])->save();
        $this->artisan('pedidos:expirar')->assertSuccessful();

        $this->assertSame(3, Mail::sent(PedidoCancelado::class)->count());
    }

    public function test_el_recordatorio_sale_una_sola_vez(): void
    {
        $venta = $this->pedido();
        $venta->forceFill(['created_at' => now()->subHours(19)])->save();

        $this->artisan('pedidos:recordar')->assertSuccessful();

        Mail::assertSent(PedidoPorExpirar::class, 1);
        $this->assertNotNull($venta->fresh()->recordatorio_enviado_en);

        $this->artisan('pedidos:recordar')->assertSuccessful();

        Mail::assertSent(PedidoPorExpirar::class, 1);
    }

    public function test_un_pedido_reciente_no_recibe_recordatorio(): void
    {
        $this->pedido();

        $this->artisan('pedidos:recordar')->assertSuccessful();

        Mail::assertNotSent(PedidoPorExpirar::class);
    }

    public function test_un_fallo_de_correo_no_revierte_la_aprobacion(): void
    {
        $venta = $this->pedido();
        $comprobante = $this->comprobante($venta);

        Mail::shouldReceive('to')->andThrow(new RuntimeException('SMTP caído'));

        $aprobado = app(ConciliacionService::class)->aprobar($comprobante, $this->admin->id);

        $this->assertSame(ComprobantePago::APROBADO, $aprobado->estado);
        $this->assertSame('Pagado', $venta->fresh()->estado);
    }

    private function pedido(): Venta
    {
        return app(VentaService::class)->crearPedidoOnline(
            [['producto_id' => $this->producto->id, 'cantidad' => 1]],
            [
                'nombre' => 'Ana Compradora',
                'nit_ci' => '7654321',
                'telefono' => '71234567',
                'email' => 'ana@example.com',
                'direccion' => 'Av. Siempre Viva 742',
            ],
            (string) Str::uuid()
        );
    }

    private function comprobante(Venta $venta): ComprobantePago
    {
        return app(ComprobantePagoService::class)->registrar(
            $venta,
            UploadedFile::fake()->create('transferencia.pdf', 30, 'application/pdf')
        );
    }

    /**
     * @return array<string, mixed>
     */
    private function datosCheckout(): array
    {
        return [
            'items' => [
                ['producto_id' => $this->producto->id, 'cantidad' => 1],
            ],
            'nombre' => 'Ana Compradora',
            'nit_ci' => '7654321',
            'telefono' => '71234567',
            'email' => 'ana@example.com',
            'direccion' => 'Av. Siempre Viva 742',
            'tipo_entrega' => 'retiro',
            'operacion_id' => (string) Str::uuid(),
        ];
    }
}
