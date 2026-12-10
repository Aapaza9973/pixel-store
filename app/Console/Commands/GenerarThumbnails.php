<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Models\ProductoImagen;
use App\Services\ProductoImagenService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;
use Throwable;

/**
 * Genera los thumbnails que faltan en la galería.
 *
 * Las fotos viejas o las creadas por un seeder no tienen archivo en `thumbs/`,
 * así que el catálogo muestra el original de hasta 1200 px. Este comando crea
 * el thumbnail con el mismo tamaño y calidad que la subida normal.
 *
 * Solo toma filas cuyo original existe; si el original falta, no hay de dónde
 * generar nada.
 */
class GenerarThumbnails extends Command
{
    protected $signature = 'fotos:thumbnails';

    protected $description = 'Genera los thumbnails que faltan de la galería de productos';

    public function handle(ProductoImagenService $imagenes): int
    {
        $disco = Storage::disk('public');

        $faltantes = ProductoImagen::query()
            ->get(['path'])
            ->filter(fn (ProductoImagen $imagen): bool => $disco->exists($imagen->path)
                && ! $disco->exists($imagen->pathThumbnail()))
            ->values();

        $this->info('Thumbnails de la galería');

        if ($faltantes->isEmpty()) {
            $this->line('No falta ningún thumbnail.');

            return self::SUCCESS;
        }

        $this->line("Faltan: {$faltantes->count()}");

        $generados = 0;
        $fallidos = 0;

        foreach ($faltantes as $imagen) {
            try {
                $imagenes->generarThumbnail($imagen->path);
                $generados++;
                $this->line('  '.$imagen->path);
            } catch (Throwable) {
                $fallidos++;
                $this->warn("  No se pudo generar: {$imagen->path}");
            }
        }

        $this->line("Thumbnails generados: {$generados}");

        if ($fallidos > 0) {
            $this->warn("No se pudo generar: {$fallidos}");
        }

        return self::SUCCESS;
    }
}
