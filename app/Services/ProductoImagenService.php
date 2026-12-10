<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Producto;
use App\Models\ProductoImagen;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Intervention\Image\Drivers\Gd\Driver as GdDriver;
use Intervention\Image\ImageManager;

/**
 * Crea las fotos de la galería de un producto.
 *
 * Es el único lugar que sube fotos y genera sus dos archivos: el original de
 * 1200 px de lado máximo y el thumbnail de 400 px en `thumbs/`. Los archivos
 * se borran en el evento `deleting` de ProductoImagen, así que borrar la fila
 * alcanza (panel, seeder o tinker). La galería es la única fuente de la foto.
 */
class ProductoImagenService
{
    private const MAX_LADO = 1200;

    private const LADO_THUMBNAIL = 400;

    /**
     * Agrega una foto al final de la galería.
     */
    public function agregar(Producto $producto, UploadedFile $archivo, bool $esPrincipal = false): ProductoImagen
    {
        $path = $archivo->store("productos/{$producto->id}", 'public');

        $this->optimizar($path);

        return $producto->imagenesGaleria()->create([
            'path' => $path,
            'alt' => $producto->nombre,
            'orden' => (int) $producto->imagenesGaleria()->max('orden') + 1,
            'es_principal' => $esPrincipal,
        ]);
    }

    /**
     * Reemplaza la foto principal: borra la fila (y sus archivos) de la anterior.
     *
     * No promueve otra foto antes de crear la nueva, porque la nueva ya nace
     * principal y el índice único lo impide.
     */
    public function reemplazarPrincipal(Producto $producto, UploadedFile $archivo): ProductoImagen
    {
        $anterior = $producto->imagenesGaleria()->where('es_principal', true)->first()
            ?? $producto->imagenesGaleria()->first();

        $anterior?->delete();

        $producto->imagenesGaleria()->where('es_principal', true)->update(['es_principal' => false]);

        return $this->agregar($producto, $archivo, true);
    }

    /**
     * Marca otra foto como principal sin borrar ninguna.
     *
     * Primero se apaga la principal anterior: el índice único parcial no admite
     * dos principales en el mismo producto.
     */
    public function marcarPrincipal(Producto $producto, ProductoImagen $imagen): void
    {
        DB::transaction(function () use ($producto, $imagen): void {
            $producto->imagenesGaleria()
                ->whereKeyNot($imagen->id)
                ->update(['es_principal' => false]);

            $imagen->update(['es_principal' => true]);
        });
    }

    /**
     * Borra la foto (la fila borra sus archivos) y deja una principal marcada.
     */
    public function eliminar(Producto $producto, ProductoImagen $imagen): void
    {
        $imagen->delete();

        $this->promoverPrincipal($producto);
    }

    /**
     * Deja una principal marcada si la galería tiene fotos y ninguna lo está.
     */
    private function promoverPrincipal(Producto $producto): void
    {
        if ($producto->imagenesGaleria()->where('es_principal', true)->exists()) {
            return;
        }

        $producto->imagenesGaleria()->first()?->update(['es_principal' => true]);
    }

    /**
     * Genera el thumbnail de una foto ya guardada.
     *
     * Es público para que el comando `fotos:thumbnails` use el mismo tamaño,
     * calidad y carpeta que la subida normal.
     */
    public function generarThumbnail(string $path): void
    {
        $disco = Storage::disk('public');
        $thumbnail = dirname($path).'/thumbs/'.basename($path);
        $disco->makeDirectory(dirname($thumbnail));

        ImageManager::usingDriver(GdDriver::class)
            ->decodePath($disco->path($path))
            ->scaleDown(width: self::LADO_THUMBNAIL, height: self::LADO_THUMBNAIL)
            ->save($disco->path($thumbnail), ...$this->opcionesEncoder($path));
    }

    /**
     * Redimensiona el original y genera el thumbnail.
     *
     * Intervention v4 cambió la API: ya no existe `read()`, se usa
     * `decodePath()` y `scaleDown()` mantiene la proporción.
     */
    private function optimizar(string $path): void
    {
        $disco = Storage::disk('public');
        $absoluto = $disco->path($path);

        ImageManager::usingDriver(GdDriver::class)
            ->decodePath($absoluto)
            ->scaleDown(width: self::MAX_LADO, height: self::MAX_LADO)
            ->save($absoluto, ...$this->opcionesEncoder($path));

        $this->generarThumbnail($path);
    }

    /**
     * `quality` solo lo aceptan los encoders con pérdida.
     *
     * @return array<string, int>
     */
    private function opcionesEncoder(string $path): array
    {
        return in_array(strtolower(pathinfo($path, PATHINFO_EXTENSION)), ['jpg', 'jpeg', 'webp'], true)
            ? ['quality' => 85]
            : [];
    }
}
