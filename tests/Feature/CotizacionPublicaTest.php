<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Mail\CotizacionEnviada;
use App\Mail\CotizacionSolicitudInterna;
use App\Models\Categoria;
use App\Models\Cotizacion;
use App\Models\Producto;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class CotizacionPublicaTest extends TestCase
{
    use DatabaseTransactions;

    private function producto(float $precio = 450, bool $visible = true): Producto
    {
        $categoria = Categoria::create(['nombre' => 'Test '.uniqid(), 'tipo' => 'Componente']);

        return Producto::create([
            'categoria_id' => $categoria->id,
            'nombre' => 'RAM 16GB '.uniqid(),
            'precio_unitario' => $precio,
            'stock' => 5,
            'umbral_alerta' => 2,
            'visible_catalogo' => $visible,
        ]);
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function solicitud(Producto $producto, array $overrides = []): array
    {
        return array_merge([
            'nombre' => 'Cliente Web',
            'telefono' => '77712345',
            'email' => 'cliente@example.com',
            'items' => [
                ['producto_id' => $producto->id, 'cantidad' => 2],
            ],
        ], $overrides);
    }

    public function test_la_pagina_de_cotizacion_se_muestra_sin_sesion(): void
    {
        $this->get(route('cotizacion.create'))
            ->assertOk()
            ->assertSee('Solicitar cotización');
    }

    public function test_un_visitante_crea_una_solicitud_con_precios_del_servidor(): void
    {
        $producto = $this->producto(450);

        $response = $this->postJson(route('cotizacion.store'), $this->solicitud($producto, [
            'items' => [
                // El navegador intenta imponer un precio: se ignora.
                ['producto_id' => $producto->id, 'cantidad' => 2, 'precio_unitario' => 1],
            ],
        ]));

        $response->assertCreated();
        $response->assertJsonPath('numero', fn ($numero) => str_starts_with($numero, 'COT-'));

        $cotizacion = Cotizacion::with('items')->latest('id')->firstOrFail();

        $this->assertSame('web', $cotizacion->origen);
        $this->assertNull($cotizacion->user_id);
        $this->assertSame('Vigente', $cotizacion->estado);
        $this->assertNotEmpty($cotizacion->token);
        $this->assertSame(900.0, (float) $cotizacion->total);
        $this->assertSame(450.0, (float) $cotizacion->items->first()->precio_unitario);

        $response->assertJsonPath(
            'redirect',
            route('cotizacion.show', ['cotizacion' => $cotizacion->id, 'token' => $cotizacion->token])
        );
    }

    public function test_la_solicitud_avisa_al_correo_interno_de_ventas(): void
    {
        Mail::fake();
        config(['mail.pedidos.destinatario' => 'ventas@pixelstore.com']);

        $producto = $this->producto(450);
        $this->postJson(route('cotizacion.store'), $this->solicitud($producto))->assertCreated();

        $cotizacion = Cotizacion::latest('id')->firstOrFail();
        $enlace = route('cotizacion.show', [
            'cotizacion' => $cotizacion->id,
            'token' => $cotizacion->token,
        ]);

        Mail::assertQueued(CotizacionSolicitudInterna::class, function (CotizacionSolicitudInterna $mail) use ($cotizacion, $enlace): bool {
            $html = $mail->render();

            return $mail->hasTo('ventas@pixelstore.com')
                && $mail->cotizacion->id === $cotizacion->id
                && str_contains($html, $cotizacion->numero)
                && str_contains($html, 'Cliente Web')
                && str_contains($html, $enlace);
        });
    }

    public function test_la_copia_al_cliente_lleva_el_enlace_con_token(): void
    {
        Mail::fake();

        $producto = $this->producto(450);
        $this->postJson(route('cotizacion.store'), $this->solicitud($producto))->assertCreated();

        $cotizacion = Cotizacion::latest('id')->firstOrFail();
        $enlace = route('cotizacion.show', [
            'cotizacion' => $cotizacion->id,
            'token' => $cotizacion->token,
        ]);

        Mail::assertQueued(CotizacionEnviada::class, function (CotizacionEnviada $mail) use ($enlace): bool {
            return $mail->hasTo('cliente@example.com') && str_contains($mail->render(), $enlace);
        });
    }

    public function test_la_solicitud_exige_nombre_y_telefono(): void
    {
        $producto = $this->producto();

        $response = $this->postJson(route('cotizacion.store'), [
            'items' => [['producto_id' => $producto->id, 'cantidad' => 1]],
        ]);

        $response->assertStatus(422);
        $response->assertJsonValidationErrors(['nombre', 'telefono']);
        $this->assertSame(0, Cotizacion::query()->count());
    }

    public function test_no_se_cotiza_un_producto_oculto_del_catalogo(): void
    {
        $producto = $this->producto(450, false);

        $response = $this->postJson(route('cotizacion.store'), $this->solicitud($producto));

        $response->assertStatus(422);
        $response->assertJsonPath('code', 'producto_no_disponible');
        $this->assertSame(0, Cotizacion::query()->count());
    }

    public function test_la_cotizacion_solo_se_ve_con_el_token(): void
    {
        $producto = $this->producto();
        $this->postJson(route('cotizacion.store'), $this->solicitud($producto))->assertCreated();

        $cotizacion = Cotizacion::latest('id')->firstOrFail();

        $this->get(route('cotizacion.show', ['cotizacion' => $cotizacion->id, 'token' => $cotizacion->token]))
            ->assertOk()
            ->assertSee($cotizacion->numero)
            ->assertSee($producto->nombre);

        $this->get(route('cotizacion.show', ['cotizacion' => $cotizacion->id, 'token' => 'token-falso']))
            ->assertNotFound();
    }

    public function test_el_panel_marca_la_solicitud_como_web(): void
    {
        $this->seed(RoleSeeder::class);
        $admin = User::where('email', 'admin@pixelstore.com')->firstOrFail();

        $producto = $this->producto();
        $this->postJson(route('cotizacion.store'), $this->solicitud($producto))->assertCreated();

        $cotizacion = Cotizacion::latest('id')->firstOrFail();

        $this->actingAs($admin)
            ->get(route('admin.cotizaciones.show', $cotizacion))
            ->assertOk()
            ->assertSee('Catálogo web (solicitud del cliente)');
    }
}
