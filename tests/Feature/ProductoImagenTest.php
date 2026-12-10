<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Categoria;
use App\Models\Marca;
use App\Models\Producto;
use App\Models\ProductoImagen;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ProductoImagenTest extends TestCase
{
    use DatabaseTransactions;

    private User $admin;

    private User $vendedor;

    private Producto $producto;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');
        $this->seed(RoleSeeder::class);

        $this->admin = User::where('email', 'admin@pixelstore.com')->firstOrFail();
        $this->vendedor = User::where('email', 'vendedor@pixelstore.com')->firstOrFail();

        $categoria = Categoria::create(['nombre' => 'Categoría Imágenes', 'tipo' => 'Componente']);
        $marca = Marca::create(['nombre' => 'Marca Imágenes']);

        $this->producto = Producto::create([
            'categoria_id' => $categoria->id,
            'marca_id' => $marca->id,
            'nombre' => 'Monitor Imágenes',
            'precio_unitario' => 1200,
            'stock' => 3,
            'umbral_alerta' => 1,
            'visible_catalogo' => true,
        ]);
    }

    public function test_admin_puede_subir_imagen(): void
    {
        $response = $this->actingAs($this->admin)->post(
            route('admin.productos.imagenes.store', $this->producto),
            ['imagenes' => [UploadedFile::fake()->image('monitor.jpg')]]
        );

        $response->assertRedirect();
        $response->assertSessionHas('success');

        $imagen = ProductoImagen::where('producto_id', $this->producto->id)->firstOrFail();

        $this->assertTrue($imagen->es_principal);
        Storage::disk('public')->assertExists($imagen->path);
    }

    public function test_solo_la_primera_imagen_es_principal(): void
    {
        $this->actingAs($this->admin)->post(
            route('admin.productos.imagenes.store', $this->producto),
            ['imagenes' => [UploadedFile::fake()->image('uno.jpg')]]
        );

        $this->actingAs($this->admin)->post(
            route('admin.productos.imagenes.store', $this->producto),
            ['imagenes' => [UploadedFile::fake()->image('dos.jpg'), UploadedFile::fake()->image('tres.jpg')]]
        );

        $this->assertSame(1, ProductoImagen::where('producto_id', $this->producto->id)->where('es_principal', true)->count());
        $this->assertSame(3, ProductoImagen::where('producto_id', $this->producto->id)->count());
    }

    public function test_vendedor_no_puede_subir_imagen(): void
    {
        $response = $this->actingAs($this->vendedor)->post(
            route('admin.productos.imagenes.store', $this->producto),
            ['imagenes' => [UploadedFile::fake()->image('monitor.jpg')]]
        );

        $response->assertForbidden();
        $this->assertSame(0, ProductoImagen::where('producto_id', $this->producto->id)->count());
    }

    public function test_la_foto_del_formulario_es_la_que_muestra_el_catalogo(): void
    {
        $this->actingAs($this->admin)->post(route('admin.productos.store'), [
            'categoria_id' => $this->producto->categoria_id,
            'nombre' => 'Teclado con foto del formulario',
            'descripcion' => 'Teclado mecánico con switches azules.',
            'precio_unitario' => 350,
            'stock' => 4,
            'umbral_alerta' => 1,
            'visible_catalogo' => '1',
            'imagen' => UploadedFile::fake()->image('teclado.jpg', 600, 600),
        ])->assertSessionHasNoErrors();

        $producto = Producto::where('nombre', 'Teclado con foto del formulario')->firstOrFail();

        // La foto entra a la galería como principal, la única fuente de la foto.
        $principal = $producto->imagenesGaleria()->where('es_principal', true)->firstOrFail();
        $this->assertSame($principal->path, $producto->fresh()->fotoPrincipal()?->path);
        Storage::disk('public')->assertExists($principal->path);

        // La tarjeta del catálogo muestra la miniatura de esa foto.
        $this->get(route('catalogo.index'))
            ->assertOk()
            ->assertSee($principal->urlThumbnail(), false);

        // La ficha usa la misma foto en la galería y en og:image.
        $this->get(route('catalogo.producto', $producto->slug))
            ->assertOk()
            ->assertSee(asset('storage/'.$principal->path), false)
            ->assertSee('<meta property="og:image" content="'.asset('storage/'.$principal->path).'">', false);
    }

    public function test_la_foto_del_formulario_reemplaza_a_la_anterior_sin_dejar_copias(): void
    {
        // Foto anterior cargada desde la galería (con su thumbnail).
        $this->actingAs($this->admin)->post(
            route('admin.productos.imagenes.store', $this->producto),
            ['imagenes' => [UploadedFile::fake()->image('vieja.jpg')]]
        );

        $vieja = ProductoImagen::where('producto_id', $this->producto->id)->firstOrFail();
        Storage::disk('public')->assertExists($vieja->path);
        Storage::disk('public')->assertExists($vieja->pathThumbnail());

        // Se cambia la foto desde el formulario de edición.
        $this->actingAs($this->admin)->put(route('admin.productos.update', $this->producto), [
            'categoria_id' => $this->producto->categoria_id,
            'nombre' => 'Monitor Imágenes',
            'descripcion' => 'Monitor de 27 pulgadas.',
            'precio_unitario' => 1200,
            'stock' => 3,
            'umbral_alerta' => 1,
            'imagen' => UploadedFile::fake()->image('nueva.jpg', 600, 600),
        ])->assertSessionHasNoErrors();

        // La fila vieja desaparece: no queda como miniatura suelta.
        $this->assertDatabaseMissing('producto_imagenes', ['id' => $vieja->id]);
        $this->assertSame(1, ProductoImagen::where('producto_id', $this->producto->id)->count());

        $nueva = ProductoImagen::where('producto_id', $this->producto->id)->firstOrFail();
        $this->assertTrue($nueva->es_principal);
        $this->assertSame($nueva->path, $this->producto->fresh()->fotoPrincipal()?->path);

        // Los archivos viejos se borran y queda un solo archivo en el disco.
        Storage::disk('public')->assertMissing($vieja->path);
        Storage::disk('public')->assertMissing($vieja->pathThumbnail());
        Storage::disk('public')->assertExists($nueva->path);

        // En el disco quedan solo la foto nueva y su thumbnail.
        $enDisco = Storage::disk('public')->allFiles();
        $esperados = [$nueva->path, $nueva->pathThumbnail()];
        sort($enDisco);
        sort($esperados);
        $this->assertSame($esperados, $enDisco);
    }

    public function test_borrar_la_principal_deja_al_producto_sin_foto(): void
    {
        $this->actingAs($this->admin)->post(
            route('admin.productos.imagenes.store', $this->producto),
            ['imagenes' => [UploadedFile::fake()->image('unica.jpg')]]
        );

        $imagen = ProductoImagen::where('producto_id', $this->producto->id)->firstOrFail();
        $this->assertSame($imagen->path, $this->producto->fresh()->fotoPrincipal()?->path);

        $this->actingAs($this->admin)->delete(
            route('admin.productos.imagenes.destroy', [$this->producto, $imagen])
        );

        $producto = $this->producto->fresh();
        $this->assertNull($producto->fotoPrincipal());
        $this->assertFalse($producto->tieneFotoPrincipal());
    }

    public function test_borrar_la_principal_promueve_la_siguiente_de_la_galeria(): void
    {
        $this->actingAs($this->admin)->post(
            route('admin.productos.imagenes.store', $this->producto),
            ['imagenes' => [UploadedFile::fake()->image('uno.jpg'), UploadedFile::fake()->image('dos.jpg')]]
        );

        $principal = $this->producto->imagenesGaleria()->where('es_principal', true)->firstOrFail();
        $siguiente = $this->producto->imagenesGaleria()->whereKeyNot($principal->id)->firstOrFail();

        $this->actingAs($this->admin)->delete(
            route('admin.productos.imagenes.destroy', [$this->producto, $principal])
        );

        // Sube la que sigue en el orden de la galería, no otra.
        $promovida = $this->producto->imagenesGaleria()->where('es_principal', true)->sole();
        $this->assertSame($siguiente->path, $promovida->path);
        $this->assertSame($siguiente->path, $this->producto->fresh()->fotoPrincipal()?->path);
    }

    public function test_la_foto_del_formulario_se_optimiza_igual_que_la_de_la_galeria(): void
    {
        $this->actingAs($this->admin)->post(route('admin.productos.store'), [
            'categoria_id' => $this->producto->categoria_id,
            'nombre' => 'Mouse con foto grande',
            'descripcion' => 'Mouse óptico.',
            'precio_unitario' => 120,
            'stock' => 2,
            'umbral_alerta' => 1,
            'imagen' => UploadedFile::fake()->image('grande.jpg', 2000, 2000),
        ])->assertSessionHasNoErrors();

        $producto = Producto::where('nombre', 'Mouse con foto grande')->firstOrFail();
        $imagen = $producto->fotoPrincipal();

        $this->assertNotNull($imagen);
        // Las dos rutas de carga guardan la foto y su thumbnail en el mismo lugar.
        $this->assertStringStartsWith("productos/{$producto->id}/", $imagen->path);
        Storage::disk('public')->assertExists($imagen->path);
        Storage::disk('public')->assertExists($imagen->pathThumbnail());
    }

    public function test_borrar_el_producto_borra_los_archivos_de_la_galeria(): void
    {
        $this->actingAs($this->admin)->post(
            route('admin.productos.imagenes.store', $this->producto),
            ['imagenes' => [UploadedFile::fake()->image('uno.jpg'), UploadedFile::fake()->image('dos.jpg')]]
        );

        $rutas = ProductoImagen::where('producto_id', $this->producto->id)->get()
            ->flatMap(fn (ProductoImagen $imagen) => [$imagen->path, $imagen->pathThumbnail()])
            ->all();

        $this->actingAs($this->admin)
            ->delete(route('admin.productos.destroy', $this->producto))
            ->assertRedirect(route('admin.productos.index'));

        $this->assertDatabaseMissing('producto_imagenes', ['producto_id' => $this->producto->id]);
        Storage::disk('public')->assertMissing($rutas);
    }

    public function test_borrar_el_producto_desde_codigo_tambien_borra_los_archivos(): void
    {
        // Cubre seeders y tinker: borra el modelo, no pasa por el controlador.
        $this->actingAs($this->admin)->post(
            route('admin.productos.imagenes.store', $this->producto),
            ['imagenes' => [UploadedFile::fake()->image('uno.jpg'), UploadedFile::fake()->image('dos.jpg')]]
        );

        $rutas = ProductoImagen::where('producto_id', $this->producto->id)->get()
            ->flatMap(fn (ProductoImagen $imagen) => [$imagen->path, $imagen->pathThumbnail()])
            ->all();

        $this->producto->delete();

        $this->assertDatabaseMissing('producto_imagenes', ['producto_id' => $this->producto->id]);
        Storage::disk('public')->assertMissing($rutas);
    }

    public function test_cambiar_la_foto_principal_no_borra_ninguna(): void
    {
        $this->actingAs($this->admin)->post(
            route('admin.productos.imagenes.store', $this->producto),
            ['imagenes' => [UploadedFile::fake()->image('uno.jpg'), UploadedFile::fake()->image('dos.jpg')]]
        );

        $principal = $this->producto->imagenesGaleria()->where('es_principal', true)->firstOrFail();
        $otra = $this->producto->imagenesGaleria()->whereKeyNot($principal->id)->firstOrFail();

        $rutas = ProductoImagen::where('producto_id', $this->producto->id)->get()
            ->flatMap(fn (ProductoImagen $imagen) => [$imagen->path, $imagen->pathThumbnail()])
            ->all();

        $this->actingAs($this->admin)
            ->post(route('admin.productos.imagenes.principal', [$this->producto, $otra]))
            ->assertRedirect()
            ->assertSessionHas('success');

        // Las dos filas y sus archivos siguen ahí; solo cambia la marca.
        $this->assertSame(2, ProductoImagen::where('producto_id', $this->producto->id)->count());
        $this->assertTrue($otra->fresh()->es_principal);
        $this->assertFalse($principal->fresh()->es_principal);
        $this->assertSame($otra->id, $this->producto->fresh()->fotoPrincipal()?->id);
        Storage::disk('public')->assertExists($rutas);
    }

    public function test_admin_puede_eliminar_imagen(): void
    {
        $this->actingAs($this->admin)->post(
            route('admin.productos.imagenes.store', $this->producto),
            ['imagenes' => [UploadedFile::fake()->image('borrar.jpg')]]
        );

        $imagen = ProductoImagen::where('producto_id', $this->producto->id)->firstOrFail();

        $response = $this->actingAs($this->admin)->delete(
            route('admin.productos.imagenes.destroy', [$this->producto, $imagen])
        );

        $response->assertRedirect();
        $this->assertDatabaseMissing('producto_imagenes', ['id' => $imagen->id]);
        Storage::disk('public')->assertMissing($imagen->path);
    }
}
