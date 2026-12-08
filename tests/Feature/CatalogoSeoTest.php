<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Categoria;
use App\Models\Producto;
use App\Models\ProductoImagen;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

/**
 * HU-S3-06: metadatos por producto en la ficha pública.
 *
 * Cubre lo que no estaba probado: el `og:image` sale de la galería del producto
 * (con fallback al logo) y el `BreadcrumbList` se arma con la categoría real.
 */
class CatalogoSeoTest extends TestCase
{
    use DatabaseTransactions;

    private Categoria $categoria;

    protected function setUp(): void
    {
        parent::setUp();

        $this->categoria = Categoria::create(['nombre' => 'Componentes SEO', 'tipo' => 'Componente']);
    }

    public function test_la_ficha_declara_las_migas_de_pan_estructuradas(): void
    {
        $producto = $this->producto();

        $this->get(route('catalogo.producto', $producto->slug))
            ->assertOk()
            ->assertSee('"@type":"BreadcrumbList"', false)
            ->assertSee('"position":1,"name":"Inicio"', false)
            ->assertSee('"position":2,"name":"Catálogo"', false)
            ->assertSee('"position":3,"name":"Componentes SEO"', false)
            ->assertSee('"position":4,"name":"Teclado SEO"', false);
    }

    public function test_la_ficha_usa_la_imagen_del_producto_como_og_image(): void
    {
        $producto = $this->producto();

        ProductoImagen::create([
            'producto_id' => $producto->id,
            'path' => 'productos/teclado-seo.jpg',
            'alt' => 'Teclado SEO de frente',
            'orden' => 1,
            'es_principal' => true,
        ]);

        $this->get(route('catalogo.producto', $producto->slug))
            ->assertOk()
            ->assertSee('<meta property="og:image" content="'.asset('storage/productos/teclado-seo.jpg').'">', false)
            ->assertSee('"image":"'.asset('storage/productos/teclado-seo.jpg').'"', false);
    }

    public function test_sin_imagen_el_og_image_cae_al_logo(): void
    {
        $producto = $this->producto();

        $this->get(route('catalogo.producto', $producto->slug))
            ->assertOk()
            ->assertSee('<meta property="og:image" content="'.asset('images/logo/pixel-logo-horizontal.png').'">', false)
            ->assertDontSee('"image":', false);
    }

    public function test_un_producto_sin_stock_se_declara_agotado_con_su_precio(): void
    {
        $producto = $this->producto(stock: 0);

        $this->get(route('catalogo.producto', $producto->slug))
            ->assertOk()
            ->assertSee('"availability":"https://schema.org/OutOfStock"', false)
            ->assertSee('"price":"450.00"', false)
            ->assertSee('"sku":"SEO-001"', false);
    }

    private function producto(int $stock = 4): Producto
    {
        return Producto::create([
            'categoria_id' => $this->categoria->id,
            'nombre' => 'Teclado SEO',
            'descripcion' => 'Teclado mecánico para pruebas de metadatos.',
            'sku' => 'SEO-001',
            'precio_unitario' => 450,
            'stock' => $stock,
            'umbral_alerta' => 1,
            'visible_catalogo' => true,
        ]);
    }
}
