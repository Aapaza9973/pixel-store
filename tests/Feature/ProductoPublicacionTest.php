<?php

namespace Tests\Feature;

use App\Models\Categoria;
use App\Models\Marca;
use App\Models\Producto;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Database\Seeders\UbicacionSeeder;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

/**
 * Regla de publicación: un producto no entra al catálogo sin foto principal y
 * sin descripción. Los productos ya cargados no se tocan: se pueden seguir
 * editando aunque les falte la foto.
 */
class ProductoPublicacionTest extends TestCase
{
    use DatabaseTransactions;

    private User $admin;

    private Categoria $categoria;

    private Marca $marca;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RoleSeeder::class);
        $this->seed(UbicacionSeeder::class);

        $this->admin = User::where('email', 'admin@pixelstore.com')->firstOrFail();
        $this->categoria = Categoria::create(['nombre' => 'Categoría Publicación', 'tipo' => 'Componente']);
        $this->marca = Marca::create(['nombre' => 'Marca Publicación']);
    }

    /**
     * @param  array<string, mixed>  $cambios
     * @return array<string, mixed>
     */
    private function datosProducto(array $cambios = []): array
    {
        return array_merge([
            'categoria_id' => $this->categoria->id,
            'marca_id' => $this->marca->id,
            'nombre' => 'Producto para publicar',
            'descripcion' => 'Descripción completa del producto.',
            'precio_unitario' => 900,
            'costo' => 700,
            'stock' => 4,
            'umbral_alerta' => 1,
            'sku' => 'SKU-PUB-001',
            'visible_catalogo' => '1',
        ], $cambios);
    }

    private function producto(array $cambios = []): Producto
    {
        return Producto::create(array_merge([
            'categoria_id' => $this->categoria->id,
            'nombre' => 'Producto viejo',
            'slug' => 'producto-viejo',
            'descripcion' => null,
            'precio_unitario' => 500,
            'stock' => 3,
            'umbral_alerta' => 1,
            'visible_catalogo' => true,
        ], $cambios));
    }

    public function test_no_se_puede_publicar_un_producto_nuevo_sin_foto_ni_descripcion(): void
    {
        $response = $this->actingAs($this->admin)
            ->post(route('admin.productos.store'), $this->datosProducto([
                'descripcion' => '',
            ]));

        $response->assertSessionHasErrors('visible_catalogo');
        $this->assertDatabaseMissing('productos', ['nombre' => 'Producto para publicar']);
    }

    public function test_no_se_puede_publicar_un_producto_nuevo_sin_foto_aunque_tenga_descripcion(): void
    {
        $response = $this->actingAs($this->admin)
            ->post(route('admin.productos.store'), $this->datosProducto());

        $response->assertSessionHasErrors('visible_catalogo');
        $this->assertDatabaseMissing('productos', ['nombre' => 'Producto para publicar']);
    }

    public function test_no_se_puede_publicar_un_producto_nuevo_sin_descripcion_aunque_tenga_foto(): void
    {
        $response = $this->actingAs($this->admin)
            ->post(route('admin.productos.store'), $this->datosProducto([
                'descripcion' => '   ',
                'imagen' => UploadedFile::fake()->image('producto.jpg', 400, 400),
            ]));

        $response->assertSessionHasErrors('visible_catalogo');
        $this->assertDatabaseMissing('productos', ['nombre' => 'Producto para publicar']);
    }

    public function test_un_producto_oculto_se_puede_guardar_sin_foto_ni_descripcion(): void
    {
        $response = $this->actingAs($this->admin)
            ->post(route('admin.productos.store'), $this->datosProducto([
                'descripcion' => '',
                'visible_catalogo' => '0',
            ]));

        $response->assertSessionHasNoErrors();
        $this->assertDatabaseHas('productos', [
            'nombre' => 'Producto para publicar',
            'visible_catalogo' => false,
        ]);
    }

    public function test_un_producto_visible_sin_foto_se_puede_seguir_editando(): void
    {
        $producto = $this->producto(['visible_catalogo' => true]);

        $response = $this->actingAs($this->admin)
            ->put(route('admin.productos.update', $producto), $this->datosProducto([
                'nombre' => 'Producto viejo',
                'precio_unitario' => 650,
                'descripcion' => '',
            ]));

        $response->assertSessionHasNoErrors();
        $this->assertDatabaseHas('productos', [
            'id' => $producto->id,
            'precio_unitario' => 650,
        ]);
    }

    public function test_no_se_puede_publicar_desde_la_edicion_sin_foto_ni_descripcion(): void
    {
        $producto = $this->producto(['visible_catalogo' => false]);

        $response = $this->actingAs($this->admin)
            ->put(route('admin.productos.update', $producto), $this->datosProducto([
                'nombre' => 'Producto viejo',
                'descripcion' => '',
                'sku' => $producto->sku,
            ]));

        $response->assertSessionHasErrors('visible_catalogo');
        $this->assertDatabaseHas('productos', [
            'id' => $producto->id,
            'visible_catalogo' => false,
        ]);
    }

    public function test_una_foto_de_la_galeria_alcanza_para_publicar(): void
    {
        $producto = $this->producto(['visible_catalogo' => false]);

        $producto->imagenesGaleria()->create([
            'path' => 'productos/'.$producto->id.'/foto.jpg',
            'alt' => 'Foto',
            'orden' => 1,
            'es_principal' => true,
        ]);

        $response = $this->actingAs($this->admin)
            ->put(route('admin.productos.update', $producto), $this->datosProducto([
                'nombre' => 'Producto viejo',
            ]));

        $response->assertSessionHasNoErrors();
        $this->assertDatabaseHas('productos', [
            'id' => $producto->id,
            'visible_catalogo' => true,
        ]);
    }

    public function test_el_formulario_nuevo_deja_el_producto_oculto_y_avisa_que_falta_para_publicar(): void
    {
        $response = $this->actingAs($this->admin)->get(route('admin.productos.create'));

        $response->assertOk();

        // La casilla nace desmarcada.
        $response->assertDontSee('name="visible_catalogo" value="1" checked', false);

        // El aviso queda al lado de la casilla.
        $response->assertSee('Para publicar hace falta foto principal y descripción.', false);
    }

    public function test_el_inventario_avisa_que_falta_foto_y_descripcion(): void
    {
        $this->producto(['nombre' => 'Producto sin ficha', 'slug' => 'producto-sin-ficha']);

        $response = $this->actingAs($this->admin)->get(route('admin.productos.index'));

        $response->assertOk();
        $response->assertSee('Sin foto');
        $response->assertSee('Sin descripción');
    }
}
