<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Categoria;
use App\Models\Producto;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * `fotos:huerfanos` encuentra los archivos de la galería que no tienen fila y,
 * con `--borrar`, los limpia.
 */
class AuditarFotosHuerfanasTest extends TestCase
{
    use DatabaseTransactions;

    public function test_detecta_los_archivos_sin_fila_y_los_borra_solo_con_la_opcion(): void
    {
        Storage::fake('public');

        $categoria = Categoria::create(['nombre' => 'Categoría Huérfanos', 'tipo' => 'Componente']);

        $producto = Producto::create([
            'categoria_id' => $categoria->id,
            'nombre' => 'Producto con galería',
            'precio_unitario' => 100,
            'stock' => 1,
            'umbral_alerta' => 1,
        ]);

        $imagen = $producto->imagenesGaleria()->create([
            'path' => 'productos/'.$producto->id.'/foto.jpg',
            'alt' => 'Foto',
            'orden' => 1,
            'es_principal' => true,
        ]);

        $disco = Storage::disk('public');
        $disco->put($imagen->path, 'x');
        $disco->put($imagen->pathThumbnail(), 'x');

        $huerfana = 'productos/'.$producto->id.'/huerfana.jpg';
        $huerfanaThumb = 'productos/'.$producto->id.'/thumbs/huerfana.jpg';
        $disco->put($huerfana, 'x');
        $disco->put($huerfanaThumb, 'x');
        // Fuera de `productos/` no es asunto de la galería.
        $disco->put('otros/ajena.jpg', 'x');

        $this->artisan('fotos:huerfanos')
            ->expectsOutputToContain('Huérfanos: 2')
            ->assertSuccessful();

        // Sin la opción no borra nada.
        $disco->assertExists($huerfana);
        $disco->assertExists($huerfanaThumb);

        $this->artisan('fotos:huerfanos', ['--borrar' => true])
            ->expectsOutputToContain('Archivos borrados: 2')
            ->assertSuccessful();

        $disco->assertMissing($huerfana);
        $disco->assertMissing($huerfanaThumb);
        $disco->assertExists($imagen->path);
        $disco->assertExists($imagen->pathThumbnail());
        $disco->assertExists('otros/ajena.jpg');
    }

    public function test_borra_y_despues_avisa_que_no_quedan_huerfanos(): void
    {
        Storage::fake('public');
        Storage::disk('public')->put('productos/987654/foto.jpg', 'x');

        $this->artisan('fotos:huerfanos')
            ->expectsOutputToContain('Huérfanos: 1')
            ->assertSuccessful();

        // Con la base sin filas, todo archivo de la galería es huérfano.
        $this->artisan('fotos:huerfanos', ['--borrar' => true])
            ->expectsOutputToContain('Archivos borrados: 1')
            ->assertSuccessful();

        $this->artisan('fotos:huerfanos')
            ->expectsOutputToContain('No hay archivos huérfanos.')
            ->assertSuccessful();
    }
}
