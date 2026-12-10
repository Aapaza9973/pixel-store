<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Categoria;
use App\Models\Producto;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class SitemapTest extends TestCase
{
    use DatabaseTransactions;

    public function test_el_sitemap_lista_los_productos_visibles(): void
    {
        $categoria = Categoria::create(['nombre' => 'Categoría Sitemap', 'tipo' => 'Componente']);

        $producto = Producto::create([
            'categoria_id' => $categoria->id,
            'nombre' => 'Producto Sitemap',
            'precio_unitario' => 500,
            'stock' => 2,
            'umbral_alerta' => 1,
            'visible_catalogo' => true,
        ]);

        $response = $this->get(route('sitemap'));

        $response->assertOk();
        $response->assertHeader('Content-Type', 'application/xml; charset=UTF-8');
        $response->assertSee(route('home'), false);
        $response->assertSee(route('catalogo.index'), false);
        $response->assertSee(route('catalogo.producto', $producto->slug), false);
    }

    public function test_el_sitemap_no_expone_el_panel(): void
    {
        $response = $this->get(route('sitemap'));

        $response->assertOk();
        $response->assertDontSee('/admin', false);
    }

    public function test_robots_apunta_al_sitemap_y_bloquea_el_panel(): void
    {
        $response = $this->get('/robots.txt');

        $response->assertOk();
        $response->assertSee('Disallow: /admin', false);
        $response->assertSee('Sitemap: '.url('/sitemap.xml'), false);
    }

    public function test_el_sitemap_incluye_las_categorias_con_productos_visibles(): void
    {
        $categoria = Categoria::create(['nombre' => 'Categoría Visible', 'tipo' => 'Componente']);

        Producto::create([
            'categoria_id' => $categoria->id,
            'nombre' => 'Producto Visible',
            'precio_unitario' => 100,
            'stock' => 3,
            'umbral_alerta' => 1,
            'visible_catalogo' => true,
        ]);

        $this->get(route('sitemap'))
            ->assertOk()
            ->assertSee(route('catalogo.index', ['categoria_id' => $categoria->id]), false);
    }

    public function test_el_sitemap_omite_las_categorias_sin_productos_visibles(): void
    {
        $categoria = Categoria::create(['nombre' => 'Categoría Oculta', 'tipo' => 'Componente']);

        Producto::create([
            'categoria_id' => $categoria->id,
            'nombre' => 'Producto Oculto',
            'precio_unitario' => 100,
            'stock' => 3,
            'umbral_alerta' => 1,
            'visible_catalogo' => false,
        ]);

        $this->get(route('sitemap'))
            ->assertOk()
            ->assertDontSee(route('catalogo.index', ['categoria_id' => $categoria->id]), false);
    }

    public function test_el_sitemap_incluye_las_paginas_legales(): void
    {
        $response = $this->get(route('sitemap'));

        $response->assertOk();
        $response->assertSee(route('legal.terminos'), false);
        $response->assertSee(route('legal.privacidad'), false);
        $response->assertSee(route('legal.devoluciones'), false);
    }

    public function test_el_sitemap_pagina_el_catalogo_al_superar_doce_productos(): void
    {
        $categoria = Categoria::create(['nombre' => 'Categoría Paginada', 'tipo' => 'Componente']);

        for ($i = 1; $i <= 13; $i++) {
            Producto::create([
                'categoria_id' => $categoria->id,
                'nombre' => "Producto Paginado {$i}",
                'slug' => "producto-paginado-{$i}",
                'precio_unitario' => 100,
                'stock' => 1,
                'umbral_alerta' => 1,
                'visible_catalogo' => true,
            ]);
        }

        $this->get(route('sitemap'))
            ->assertOk()
            ->assertSee(route('catalogo.index', ['page' => 2]), false);
    }
}
