<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Categoria;
use App\Models\Marca;
use App\Models\Producto;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

/**
 * Base de accesibilidad (WCAG 2.1 AA) de las páginas públicas y del login.
 *
 * No es una auditoría completa: cubre lo que se rompe sin que nadie lo note
 * al agregar una vista nueva. El contraste y el foco se revisan a mano.
 */
class AccesibilidadTest extends TestCase
{
    use DatabaseTransactions;

    private Producto $producto;

    protected function setUp(): void
    {
        parent::setUp();

        $categoria = Categoria::create(['nombre' => 'Categoría Accesible', 'tipo' => 'Componente']);
        $marca = Marca::create(['nombre' => 'Marca Accesible']);

        $this->producto = Producto::create([
            'categoria_id' => $categoria->id,
            'marca_id' => $marca->id,
            'nombre' => 'Teclado Accesible',
            'precio_unitario' => 450,
            'stock' => 4,
            'umbral_alerta' => 1,
            'visible_catalogo' => true,
        ]);
    }

    /**
     * @return array<string, string>
     */
    private function paginasPublicas(): array
    {
        return [
            'home' => route('home'),
            'catálogo' => route('catalogo.index'),
            'ficha de producto' => route('catalogo.producto', $this->producto->slug),
            'checkout' => route('catalogo.checkout'),
            'cotización' => route('cotizacion.create'),
            'términos' => route('legal.terminos'),
            'mi pedido' => route('pedido.mi'),
        ];
    }

    public function test_las_paginas_publicas_tienen_estructura_accesible(): void
    {
        foreach ($this->paginasPublicas() as $nombre => $url) {
            $response = $this->get($url);

            $response->assertOk();

            $html = (string) $response->getContent();

            $this->assertStringContainsString('<html lang="es"', $html, "Idioma: {$nombre}");
            $this->assertStringContainsString('Ir al contenido', $html, "Salto al contenido: {$nombre}");
            $this->assertStringContainsString('id="contenido"', $html, "Destino del salto: {$nombre}");
            $this->assertGreaterThanOrEqual(1, substr_count($html, '<h1'), "Sin <h1>: {$nombre}");

            preg_match_all('/<img\b[^>]*>/i', $html, $coincidencias);

            foreach ($coincidencias[0] as $etiqueta) {
                $this->assertMatchesRegularExpression(
                    '/\balt\s*=/i',
                    $etiqueta,
                    "Imagen sin alt en {$nombre}: {$etiqueta}"
                );
            }
        }
    }

    public function test_el_login_tiene_etiquetas_asociadas_a_sus_campos(): void
    {
        $html = (string) $this->get(route('login'))->getContent();

        $this->assertStringContainsString('<html lang="es"', $html);
        $this->assertMatchesRegularExpression('/<label[^>]*for="email"/i', $html);
        $this->assertMatchesRegularExpression('/<label[^>]*for="password"/i', $html);
        $this->assertMatchesRegularExpression('/<input[^>]*id="email"/i', $html);
        $this->assertMatchesRegularExpression('/<input[^>]*id="password"/i', $html);
    }

    public function test_el_buscador_del_catalogo_tiene_etiqueta_para_lectores(): void
    {
        $html = (string) $this->get(route('catalogo.index'))->getContent();

        // El input del header va sin texto visible: necesita label sr-only.
        $this->assertMatchesRegularExpression(
            '/<label[^>]*for="buscar-header"[^>]*class="[^"]*sr-only/i',
            $html
        );
        $this->assertMatchesRegularExpression('/<input[^>]*id="buscar-header"/i', $html);
    }

    public function test_el_contador_del_carrito_avisa_su_cambio(): void
    {
        $html = (string) $this->get(route('catalogo.index'))->getContent();

        // Región viva siempre presente y con el texto del carrito.
        $this->assertStringContainsString(
            'class="sr-only" role="status" aria-live="polite" aria-atomic="true"',
            $html
        );
        $this->assertStringContainsString('x-text="resumenCarrito"', $html);
        $this->assertStringContainsString('x-bind:aria-label="resumenCarrito"', $html);

        // El badge visual no se anuncia dos veces.
        $this->assertStringContainsString('x-cloak aria-hidden="true"', $html);
    }

    public function test_el_panel_tambien_tiene_enlace_de_salto(): void
    {
        $this->seed(RoleSeeder::class);
        $usuario = User::where('email', 'admin@pixelstore.com')->firstOrFail();

        $response = $this->actingAs($usuario)->get(route('dashboard'));

        $response->assertOk();

        $html = (string) $response->getContent();

        $this->assertStringContainsString('<html lang="es"', $html);
        $this->assertStringContainsString('Ir al contenido', $html);
        $this->assertStringContainsString('id="contenido"', $html);
        $this->assertStringContainsString('<h1', $html);
    }
}
