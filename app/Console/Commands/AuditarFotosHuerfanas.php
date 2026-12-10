<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Models\ProductoImagen;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;

/**
 * Busca archivos de la galería que no tienen fila en `producto_imagenes`.
 *
 * Quedan archivos sueltos cuando una transacción vuelve atrás después de subir
 * la foto, o cuando se borran filas con un borrado masivo que no dispara los
 * eventos del modelo. Sin `--borrar` solo informa; con `--borrar` limpia.
 *
 * Solo mira la carpeta `productos/` del disco público: es la que escribe la
 * galería.
 */
class AuditarFotosHuerfanas extends Command
{
    protected $signature = 'fotos:huerfanos {--borrar : Borra los archivos huérfanos}';

    protected $description = 'Lista los archivos de la galería que no tienen fila en producto_imagenes';

    public function handle(): int
    {
        $disco = Storage::disk('public');

        // Rutas con fila: el original y su thumbnail. `flip` deja la búsqueda
        // como clave de colección, sin recorrer el arreglo por cada archivo.
        $conocidas = ProductoImagen::query()
            ->get(['path'])
            ->flatMap(fn (ProductoImagen $imagen): array => [$imagen->path, $imagen->pathThumbnail()])
            ->flip();

        $huerfanos = collect($disco->allFiles('productos'))
            ->reject(fn (string $ruta): bool => $conocidas->has($ruta))
            ->values();

        $this->info('Archivos de la galería sin fila en producto_imagenes');

        if ($huerfanos->isEmpty()) {
            $this->line('No hay archivos huérfanos.');

            return self::SUCCESS;
        }

        $this->line("Huérfanos: {$huerfanos->count()}");

        foreach ($huerfanos as $ruta) {
            $this->line('  '.$ruta);
        }

        if (! $this->option('borrar')) {
            $this->line('No se borró nada. Para borrarlos, use --borrar.');

            return self::SUCCESS;
        }

        $disco->delete($huerfanos->all());

        $this->line("Archivos borrados: {$huerfanos->count()}");

        return self::SUCCESS;
    }
}
