<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Exceptions\DomainException;
use App\Mail\CotizacionAprobada;
use App\Mail\CotizacionListaParaPagar;
use App\Models\Categoria;
use App\Models\Cotizacion;
use App\Models\Producto;
use App\Models\User;
use App\Services\CotizacionService;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Tests\TestCase;

/**
 * Aprobación de solicitudes de cotización: descuento, estado visible para el
 * cliente, descarga en PDF y paso a pago.
 */
class CotizacionAprobacionTest extends TestCase
{
    use DatabaseTransactions;

    private User $admin;

    private User $vendedor;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleSeeder::class);
        $this->admin = User::where('email', 'admin@pixelstore.com')->firstOrFail();
        $this->vendedor = User::where('email', 'vendedor@pixelstore.com')->firstOrFail();
    }

    /**
     * Solicitud del catálogo: subtotal 900, sin descuento, vigente.
     */
    private function solicitudWeb(): Cotizacion
    {
        $cotizacion = Cotizacion::create([
            'numero' => 'COT-'.now()->format('Y').'-'.str_pad((string) random_int(1, 9999), 4, '0', STR_PAD_LEFT),
            'user_id' => null,
            'nombre_cliente' => 'Cliente Web',
            'telefono' => '77712345',
            'email' => 'cliente@example.com',
            'subtotal' => 900,
            'descuento' => 0,
            'total' => 900,
            'validez_dias' => 7,
            'fecha_emision' => now(),
            'fecha_vencimiento' => now()->addDays(7),
            'estado' => 'Vigente',
            'origen' => Cotizacion::ORIGEN_WEB,
            'token' => Str::random(48),
        ]);

        $categoria = Categoria::create(['nombre' => 'Memorias '.uniqid(), 'tipo' => 'Componente']);
        $producto = Producto::create([
            'categoria_id' => $categoria->id,
            'nombre' => 'RAM 16GB '.uniqid(),
            'precio_unitario' => 450,
            'stock' => 10,
            'umbral_alerta' => 2,
            'visible_catalogo' => true,
        ]);

        $cotizacion->items()->create([
            'producto_id' => $producto->id,
            'nombre' => $producto->nombre,
            'precio_unitario' => 450,
            'cantidad' => 2,
        ]);

        return $cotizacion;
    }

    public function test_admin_aprueba_la_solicitud_con_descuento(): void
    {
        $cotizacion = $this->solicitudWeb();

        $this->actingAs($this->admin)
            ->post(route('admin.cotizaciones.aprobar', $cotizacion), ['descuento' => 90])
            ->assertRedirect(route('admin.cotizaciones.show', $cotizacion))
            ->assertSessionHas('success');

        $cotizacion->refresh();

        $this->assertSame('Aprobada', $cotizacion->estado);
        $this->assertSame(90.0, (float) $cotizacion->descuento);
        $this->assertSame(810.0, (float) $cotizacion->total);
        $this->assertSame($this->admin->id, $cotizacion->aprobada_por_id);
        $this->assertNotNull($cotizacion->aprobada_at);
    }

    public function test_avisa_al_cliente_por_correo_cuando_se_aprueba(): void
    {
        Mail::fake();
        $cotizacion = $this->solicitudWeb();

        $this->actingAs($this->admin)
            ->post(route('admin.cotizaciones.aprobar', $cotizacion), ['descuento' => 90])
            ->assertSessionHas('success');

        $enlace = route('cotizacion.show', [
            'cotizacion' => $cotizacion->id,
            'token' => $cotizacion->token,
        ]);

        Mail::assertQueued(CotizacionAprobada::class, function (CotizacionAprobada $mail) use ($cotizacion, $enlace): bool {
            $cuerpo = $mail->render();

            return $mail->hasTo('cliente@example.com')
                && $mail->cotizacion->id === $cotizacion->id
                && str_contains($cuerpo, $enlace)
                && str_contains($cuerpo, 'Tu cotización fue aprobada')
                && str_contains($cuerpo, '810,00');
        });
    }

    public function test_no_avisa_si_la_solicitud_no_tiene_correo(): void
    {
        Mail::fake();
        $cotizacion = $this->solicitudWeb();
        $cotizacion->update(['email' => null]);

        $this->actingAs($this->admin)
            ->post(route('admin.cotizaciones.aprobar', $cotizacion), ['descuento' => 0])
            ->assertSessionHas('success');

        Mail::assertNothingOutgoing();
        $this->assertSame('Aprobada', $cotizacion->fresh()->estado);
    }

    public function test_avisa_al_cliente_con_el_enlace_de_pago_cuando_pasa_a_pago(): void
    {
        Mail::fake();
        $cotizacion = $this->solicitudWeb();

        $this->actingAs($this->admin)
            ->post(route('admin.cotizaciones.aprobar', $cotizacion), ['descuento' => 90])
            ->assertSessionHas('success');

        $this->actingAs($this->admin)
            ->post(route('admin.cotizaciones.convertir', $cotizacion))
            ->assertSessionHas('success');

        $venta = $cotizacion->fresh()->venta;
        $this->assertNotNull($venta);

        $enlacePago = route('pedido.pagar.form', [
            'venta' => $venta->id,
            'token' => $venta->token_confirmacion,
        ]);

        Mail::assertQueued(CotizacionListaParaPagar::class, function (CotizacionListaParaPagar $mail) use ($cotizacion, $enlacePago): bool {
            $cuerpo = $mail->render();

            return $mail->hasTo('cliente@example.com')
                && $mail->cotizacion->id === $cotizacion->id
                && str_contains($cuerpo, $enlacePago)
                && str_contains($cuerpo, 'Pagar ahora')
                && str_contains($cuerpo, '810,00');
        });
    }

    public function test_no_aprueba_una_cotizacion_vencida(): void
    {
        Mail::fake();
        $cotizacion = $this->solicitudWeb();
        $cotizacion->update(['fecha_vencimiento' => now()->subDay()]);

        $this->actingAs($this->admin)
            ->post(route('admin.cotizaciones.aprobar', $cotizacion), ['descuento' => 0])
            ->assertSessionHas('error');

        $this->assertSame('Vigente', $cotizacion->fresh()->estado);
        Mail::assertNothingOutgoing();
    }

    public function test_el_servicio_rechaza_aprobar_si_el_usuario_no_tiene_rol(): void
    {
        $cotizacion = $this->solicitudWeb();
        $sinRol = User::factory()->create();
        $sinRol->syncRoles([]);

        // El panel exige rol (`user.has.role`): esta guarda protege al servicio
        // si alguna otra ruta lo llama sin ese filtro.
        $this->expectException(DomainException::class);

        app(CotizacionService::class)->aprobar($cotizacion, $sinRol, 10);
    }

    public function test_el_descuento_no_puede_superar_el_subtotal(): void
    {
        $cotizacion = $this->solicitudWeb();

        $this->actingAs($this->admin)
            ->post(route('admin.cotizaciones.aprobar', $cotizacion), ['descuento' => 1000])
            ->assertSessionHas('error');

        $cotizacion->refresh();

        $this->assertSame('Vigente', $cotizacion->estado);
        $this->assertSame(0.0, (float) $cotizacion->descuento);
    }

    public function test_el_vendedor_respeta_el_limite_de_descuento_de_su_rol(): void
    {
        $cotizacion = $this->solicitudWeb();

        // El rol Vendedor no aprueba por defecto: se le da el permiso para
        // probar solo el límite de descuento (10 % de 900 = 90 Bs).
        $this->vendedor->givePermissionTo('editar cotizaciones');

        $this->actingAs($this->vendedor)
            ->post(route('admin.cotizaciones.aprobar', $cotizacion), ['descuento' => 200])
            ->assertSessionHas('error');

        $this->assertSame('Vigente', $cotizacion->fresh()->estado);

        $this->actingAs($this->vendedor)
            ->post(route('admin.cotizaciones.aprobar', $cotizacion), ['descuento' => 90])
            ->assertSessionHas('success');

        $this->assertSame('Aprobada', $cotizacion->fresh()->estado);
    }

    public function test_un_usuario_sin_permiso_no_aprueba(): void
    {
        $cotizacion = $this->solicitudWeb();

        $cliente = User::factory()->create();
        $cliente->assignRole('Cliente');

        $this->actingAs($cliente)
            ->post(route('admin.cotizaciones.aprobar', $cotizacion), ['descuento' => 0])
            ->assertForbidden();

        $this->assertSame('Vigente', $cotizacion->fresh()->estado);
    }

    public function test_la_solicitud_aprobada_pasa_a_pago_y_el_cliente_lo_ve(): void
    {
        $cotizacion = $this->solicitudWeb();

        $this->actingAs($this->admin)
            ->post(route('admin.cotizaciones.aprobar', $cotizacion), ['descuento' => 90])
            ->assertSessionHas('success');

        $this->actingAs($this->admin)
            ->post(route('admin.cotizaciones.convertir', $cotizacion))
            ->assertRedirect();

        $cotizacion->refresh();
        $venta = $cotizacion->venta;

        $this->assertSame('Convertida', $cotizacion->estado);
        $this->assertNotNull($venta);
        $this->assertSame('web', $venta->origen);
        $this->assertNotEmpty($venta->token_confirmacion);
        $this->assertSame(810.0, (float) $venta->total);

        $this->get(route('cotizacion.show', [
            'cotizacion' => $cotizacion->id,
            'token' => $cotizacion->token,
        ]))
            ->assertOk()
            ->assertSee('Tu cotización fue aprobada')
            ->assertSee('Aprobada')
            ->assertSee('Pagar ahora')
            ->assertSee('Descargar PDF')
            ->assertSee('Imprimir');

        $this->get(route('pedido.pagar.form', [
            'venta' => $venta->id,
            'token' => $venta->token_confirmacion,
        ]))->assertOk();
    }

    public function test_el_pdf_no_se_descarga_mientras_la_solicitud_sigue_en_revision(): void
    {
        $cotizacion = $this->solicitudWeb();

        $this->get(route('cotizacion.pdf', [
            'cotizacion' => $cotizacion->id,
            'token' => $cotizacion->token,
        ]))->assertForbidden();
    }

    public function test_el_cliente_descarga_el_pdf_cuando_la_cotizacion_esta_aprobada(): void
    {
        $cotizacion = $this->solicitudWeb();

        $this->actingAs($this->admin)
            ->post(route('admin.cotizaciones.aprobar', $cotizacion), ['descuento' => 90])
            ->assertSessionHas('success');

        $cotizacion->refresh();

        $response = $this->get(route('cotizacion.pdf', [
            'cotizacion' => $cotizacion->id,
            'token' => $cotizacion->token,
        ]));

        $response->assertOk();
        $this->assertStringContainsString('application/pdf', (string) $response->headers->get('Content-Type'));
        $this->assertStringContainsString(
            'attachment; filename="cotizacion-'.$cotizacion->numero.'.pdf"',
            (string) $response->headers->get('Content-Disposition')
        );

        $this->get(route('cotizacion.pdf', [
            'cotizacion' => $cotizacion->id,
            'token' => 'token-falso',
        ]))->assertNotFound();
    }

    public function test_la_hoja_de_impresion_tampoco_se_abre_en_revision(): void
    {
        $cotizacion = $this->solicitudWeb();

        $this->get(route('cotizacion.imprimir', [
            'cotizacion' => $cotizacion->id,
            'token' => $cotizacion->token,
        ]))->assertForbidden();
    }

    public function test_el_cliente_abre_la_hoja_a4_para_imprimir_cuando_esta_aprobada(): void
    {
        $cotizacion = $this->solicitudWeb();

        $this->actingAs($this->admin)
            ->post(route('admin.cotizaciones.aprobar', $cotizacion), ['descuento' => 90])
            ->assertSessionHas('success');

        $cotizacion->refresh();

        $this->get(route('cotizacion.imprimir', [
            'cotizacion' => $cotizacion->id,
            'token' => $cotizacion->token,
        ]))
            ->assertOk()
            ->assertSee($cotizacion->numero)
            ->assertSee('TOTAL')
            ->assertSee('810,00')
            ->assertSee('Imprimir')
            ->assertSee('Qué sigue');

        $this->get(route('cotizacion.imprimir', [
            'cotizacion' => $cotizacion->id,
            'token' => 'token-falso',
        ]))->assertNotFound();
    }

    public function test_la_hoja_muestra_el_estado_en_revision_y_el_descuento(): void
    {
        $cotizacion = $this->solicitudWeb();

        $this->get(route('cotizacion.show', [
            'cotizacion' => $cotizacion->id,
            'token' => $cotizacion->token,
        ]))
            ->assertOk()
            ->assertSee('En revisión')
            ->assertDontSee('Pagar ahora')
            ->assertDontSee('Descargar PDF')
            ->assertDontSee('Imprimir');

        $this->actingAs($this->admin)
            ->post(route('admin.cotizaciones.aprobar', $cotizacion), ['descuento' => 90]);

        $this->get(route('cotizacion.show', [
            'cotizacion' => $cotizacion->id,
            'token' => $cotizacion->token,
        ]))
            ->assertOk()
            ->assertSee('Descuento')
            ->assertSee('810,00');
    }
}
