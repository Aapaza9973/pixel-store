<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Categoria;
use App\Models\Marca;
use App\Models\Producto;
use App\Models\ProductoImagen;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

/**
 * Usabilidad del catálogo público: imágenes con tamaño y carga diferida, estado
 * vacío con salida, y un checkout que el teléfono puede rellenar.
 */
class CatalogoUsabilidadTest extends TestCase
{
    use DatabaseTransactions;

    private Producto $producto;

    protected function setUp(): void
    {
        parent::setUp();

        $categoria = Categoria::create(['nombre' => 'Categoría Tienda', 'tipo' => 'Componente']);
        $marca = Marca::create(['nombre' => 'Marca Tienda']);

        $this->producto = Producto::create([
            'categoria_id' => $categoria->id,
            'marca_id' => $marca->id,
            'nombre' => 'Producto de tienda',
            'descripcion' => 'Un producto con foto.',
            'precio_unitario' => 500,
            'stock' => 3,
            'umbral_alerta' => 1,
            'visible_catalogo' => true,
        ]);

        ProductoImagen::create([
            'producto_id' => $this->producto->id,
            'path' => 'productos/demo.png',
            'alt' => 'Foto del producto de tienda',
            'orden' => 1,
            'es_principal' => true,
        ]);
    }

    public function test_las_tarjetas_cargan_la_imagen_con_tamano_y_diferida(): void
    {
        $html = (string) $this->get(route('catalogo.index'))->getContent();

        $this->assertMatchesRegularExpression(
            '/<img[^>]*width="400"[^>]*height="400"[^>]*loading="lazy"/i',
            $html
        );
    }

    public function test_el_boton_de_agregar_anuncia_el_cambio_al_lector(): void
    {
        $html = (string) $this->get(route('catalogo.index'))->getContent();

        $this->assertMatchesRegularExpression('/<span[^>]*role="status"[^>]*>Agregado/', $html);
    }

    public function test_sin_resultados_el_catalogo_ofrece_una_salida(): void
    {
        $response = $this->get(route('catalogo.index', ['buscar' => 'zzzzzzzz']));

        $response->assertOk();
        $response->assertSee('No encontramos productos con esos filtros.');
        $response->assertSee('Ver todo el catálogo');
    }

    public function test_un_producto_sin_foto_muestra_un_aviso_y_no_una_imagen_rota(): void
    {
        $categoria = Categoria::create(['nombre' => 'Categoría Sin Foto', 'tipo' => 'Componente']);

        Producto::create([
            'categoria_id' => $categoria->id,
            'nombre' => 'Producto sin foto',
            'precio_unitario' => 100,
            'stock' => 2,
            'umbral_alerta' => 1,
            'visible_catalogo' => true,
        ]);

        $response = $this->get(route('catalogo.index'));

        $response->assertSee('Sin imagen');
        $this->assertStringNotContainsString('productos/.png', (string) $response->getContent());
    }

    public function test_el_pie_muestra_los_datos_de_la_tienda(): void
    {
        $response = $this->get(route('catalogo.index'));

        $response->assertOk();
        $response->assertSee('Mall Gran Vía, Av. Perú, Vita');
        $response->assertSee('La Paz, Bolivia');
        $response->assertSee('10:00 – 20:00');
        $response->assertSee('https://wa.me/59168971745', false);
        $response->assertSee('mailto:'.config('tienda.email'), false);
    }

    public function test_el_checkout_se_puede_completar_con_el_autocompletado(): void
    {
        $html = (string) $this->get(route('catalogo.checkout'))->getContent();

        $this->assertStringContainsString('autocomplete="name"', $html);
        $this->assertStringContainsString('autocomplete="email"', $html);
        $this->assertStringContainsString('autocomplete="tel"', $html);
        $this->assertStringContainsString('autocomplete="street-address"', $html);
        $this->assertStringContainsString('inputmode="tel"', $html);
    }
}
