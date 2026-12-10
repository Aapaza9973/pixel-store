<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Categoria;
use App\Models\Producto;
use App\Models\ProductoImagen;
use App\Services\ProductoImagenService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * `fotos:thumbnails` completa los thumbnails que faltan con el mismo tamaño y
 * carpeta que la subida normal.
 */
class GenerarThumbnailsTest extends TestCase
{
    use DatabaseTransactions;

    public function test_genera_los_thumbnails_que_faltan_con_el_tamano_del_servicio(): void
    {
        Storage::fake('public');

        $categoria = Categoria::create(['nombre' => 'Categoría Thumbnails', 'tipo' => 'Componente']);

        $producto = Producto::create([
            'categoria_id' => $categoria->id,
            'nombre' => 'Producto con thumbnail',
            'precio_unitario' => 100,
            'stock' => 1,
            'umbral_alerta' => 1,
        ]);

        // La subida normal deja el original y su thumbnail.
        $imagen = app(ProductoImagenService::class)->agregar(
            $producto,
            UploadedFile::fake()->image('grande.jpg', 2000, 2000),
            true
        );

        $disco = Storage::disk('public');
        $disco->assertExists($imagen->pathThumbnail());

        // Borrar solo el thumbnail imita una foto vieja o creada por seeder.
        $disco->delete($imagen->pathThumbnail());
        $disco->assertMissing($imagen->pathThumbnail());

        $this->artisan('fotos:thumbnails')
            ->expectsOutputToContain('Faltan: 1')
            ->expectsOutputToContain('Thumbnails generados: 1')
            ->assertSuccessful();

        $disco->assertExists($imagen->pathThumbnail());

        [$ancho, $alto] = getimagesize($disco->path($imagen->pathThumbnail()));

        $this->assertSame(400, $ancho);
        $this->assertSame(400, $alto);

        // Una segunda corrida no hace nada.
        $this->artisan('fotos:thumbnails')
            ->expectsOutputToContain('No falta ningún thumbnail.')
            ->assertSuccessful();
    }

    public function test_ignora_las_filas_cuyo_original_no_existe(): void
    {
        Storage::fake('public');

        $categoria = Categoria::create(['nombre' => 'Categoría Thumbnails Rotos', 'tipo' => 'Componente']);

        $producto = Producto::create([
            'categoria_id' => $categoria->id,
            'nombre' => 'Producto sin original',
            'precio_unitario' => 100,
            'stock' => 1,
            'umbral_alerta' => 1,
        ]);

        ProductoImagen::create([
            'producto_id' => $producto->id,
            'path' => 'productos/'.$producto->id.'/no-existe.jpg',
            'orden' => 1,
            'es_principal' => true,
        ]);

        $this->artisan('fotos:thumbnails')
            ->expectsOutputToContain('No falta ningún thumbnail.')
            ->assertSuccessful();
    }
}
