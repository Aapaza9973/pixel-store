<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Categoria;
use App\Models\Marca;
use App\Models\Producto;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * El comando `ux:auditar` es la medición que pide el análisis de impacto: saca
 * los números de la base, no de una opinión.
 */
class AuditarUxTest extends TestCase
{
    use DatabaseTransactions;

    public function test_el_informe_corre_y_muestra_las_secciones(): void
    {
        $this->artisan('ux:auditar')
            ->expectsOutputToContain('Altas incompletas')
            ->expectsOutputToContain('Avisos de stock')
            ->expectsOutputToContain('Tasas de error')
            ->assertSuccessful();
    }

    public function test_una_foto_de_la_galeria_cuenta_como_imagen_del_producto(): void
    {
        $categoria = Categoria::create(['nombre' => 'Categoría Fotos', 'tipo' => 'Componente']);

        $conGaleria = Producto::create([
            'categoria_id' => $categoria->id,
            'nombre' => 'Producto con foto en galería',
            'precio_unitario' => 100,
            'stock' => 2,
            'umbral_alerta' => 1,
            'visible_catalogo' => true,
        ]);

        $conGaleria->imagenesGaleria()->create([
            'path' => 'productos/'.$conGaleria->id.'/foto.jpg',
            'alt' => 'Foto',
            'orden' => 1,
            'es_principal' => true,
        ]);

        Producto::create([
            'categoria_id' => $categoria->id,
            'nombre' => 'Producto sin ninguna foto',
            'precio_unitario' => 100,
            'stock' => 2,
            'umbral_alerta' => 1,
            'visible_catalogo' => true,
        ]);

        $this->artisan('ux:auditar')
            ->expectsOutputToContain('Visibles sin imagen: 1')
            ->expectsOutputToContain('Productos sin foto: 1')
            ->assertSuccessful();
    }

    public function test_una_descripcion_con_solo_html_cuenta_como_sin_descripcion(): void
    {
        $categoria = Categoria::create(['nombre' => 'Categoría Descripción', 'tipo' => 'Componente']);

        $base = [
            'categoria_id' => $categoria->id,
            'precio_unitario' => 100,
            'stock' => 2,
            'umbral_alerta' => 1,
            'visible_catalogo' => true,
        ];

        Producto::create($base + ['nombre' => 'Solo etiquetas', 'descripcion' => '<p> </p>']);
        Producto::create($base + ['nombre' => 'Solo espacios', 'descripcion' => '   ']);
        Producto::create($base + ['nombre' => 'Con texto', 'descripcion' => '<p>Texto real</p>']);

        $this->artisan('ux:auditar')
            ->expectsOutputToContain('Visibles sin descripción: 2')
            ->assertSuccessful();
    }

    public function test_muestra_las_filas_sin_archivo_y_los_archivos_sin_fila(): void
    {
        Storage::fake('public');

        $categoria = Categoria::create(['nombre' => 'Categoría Fotos Rotas', 'tipo' => 'Componente']);

        $producto = Producto::create([
            'categoria_id' => $categoria->id,
            'nombre' => 'Producto con galería mixta',
            'precio_unitario' => 100,
            'stock' => 2,
            'umbral_alerta' => 1,
            'visible_catalogo' => true,
        ]);

        $presente = $producto->imagenesGaleria()->create([
            'path' => 'productos/'.$producto->id.'/buena.jpg',
            'alt' => 'Foto',
            'orden' => 1,
            'es_principal' => true,
        ]);

        // La fila existe, pero el archivo no: la tienda muestra una imagen rota.
        $producto->imagenesGaleria()->create([
            'path' => 'productos/'.$producto->id.'/rota.jpg',
            'alt' => 'Foto rota',
            'orden' => 2,
            'es_principal' => false,
        ]);

        $disco = Storage::disk('public');
        // Sin thumbnail: es lo normal en fotos legacy, no cuenta como problema.
        $disco->put($presente->path, 'x');

        // Archivo suelto en la carpeta de un producto.
        $disco->put('productos/'.$producto->id.'/suelta.jpg', 'x');
        // Foto vieja suelta en la raíz de `productos/`, sin carpeta de producto.
        $disco->put('productos/vieja.jpg', 'x');
        // Fuera de `productos/` no es asunto de la galería.
        $disco->put('otros/ajena.jpg', 'x');

        $this->artisan('ux:auditar')
            ->expectsOutputToContain('Filas de la galería con archivo faltante: 1')
            ->expectsOutputToContain('Archivos en disco sin fila: 2')
            ->expectsOutputToContain('Sueltas en productos/ (formato viejo): 1')
            ->expectsOutputToContain('Productos con archivos sin fila: 1')
            ->assertSuccessful();
    }

    public function test_cuenta_los_productos_bajo_el_umbral(): void
    {
        $categoria = Categoria::create(['nombre' => 'Categoría UX', 'tipo' => 'Componente']);
        $marca = Marca::create(['nombre' => 'Marca UX']);

        Producto::create([
            'categoria_id' => $categoria->id,
            'marca_id' => $marca->id,
            'nombre' => 'Producto con stock bajo',
            'precio_unitario' => 100,
            'stock' => 1,
            'umbral_alerta' => 5,
            'visible_catalogo' => true,
        ]);

        $this->artisan('ux:auditar')
            ->expectsOutputToContain('Productos en o bajo el umbral: 1')
            ->assertSuccessful();
    }
}
