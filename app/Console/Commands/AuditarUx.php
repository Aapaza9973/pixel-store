<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Models\AlertaStock;
use App\Models\Devolucion;
use App\Models\Producto;
use App\Models\ProductoImagen;
use App\Models\Venta;
use Illuminate\Console\Command;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Storage;

/**
 * Mide las señales de usabilidad que la clase pide con números: altas sin
 * precio, avisos de stock, pedidos abandonados y tasa de ventas canceladas.
 *
 * No es un tablero: es un informe de consola para mirar antes de una entrega o
 * después de una semana de uso. Los números salen de la base, no de una
 * encuesta.
 *
 * También cruza la galería con el disco: una fila sin archivo muestra una
 * imagen rota y un archivo sin fila nunca se muestra.
 */
class AuditarUx extends Command
{
    protected $signature = 'ux:auditar {--dias=30 : Ventana para las tasas de error}';

    protected $description = 'Mide señales de usabilidad: altas incompletas, stock bajo, pedidos abandonados y ventas canceladas';

    public function handle(): int
    {
        $dias = (int) $this->option('dias');
        $desde = now()->subDays($dias);

        $this->info("Informe de usabilidad · últimos {$dias} días");

        $this->line('');
        $this->line('Altas incompletas');

        $sinPrecio = Producto::query()->where(fn ($q) => $q->whereNull('precio_unitario')->orWhere('precio_unitario', '<=', 0))->count();
        $sinCategoria = Producto::query()->whereNull('categoria_id')->count();
        // Misma idea de "foto" que la regla de publicación y el catálogo: la
        // galería es la única fuente.
        $sinFoto = Producto::query()
            ->whereDoesntHave('imagenesGaleria')
            ->count();
        $ocultos = Producto::query()->where('visible_catalogo', false)->count();

        $this->line("Productos con precio en cero: {$sinPrecio}");
        $this->line("Productos sin categoría: {$sinCategoria}");
        $this->line("Productos sin foto: {$sinFoto}");
        $this->line("Productos ocultos del catálogo: {$ocultos}");

        $this->line('');
        $this->line('Avisos de stock');

        $bajoUmbral = Producto::query()
            ->whereColumn('stock', '<=', 'umbral_alerta')
            ->count();

        $this->line("Productos en o bajo el umbral: {$bajoUmbral}");
        $this->line('Alertas sin leer: '.AlertaStock::query()->noLeidas()->count());

        $this->line('');
        $this->line('Tienda pública');

        $visibles = Producto::query()->where('visible_catalogo', true);

        $visiblesSinImagen = (clone $visibles)
            ->whereDoesntHave('imagenesGaleria')
            ->count();
        // Misma idea de "descripción" que el badge del inventario: HTML vacío o
        // solo espacios no cuentan.
        $visiblesSinDescripcion = (clone $visibles)->sinDescripcion()->count();
        $visiblesAgotados = (clone $visibles)->where('stock', '<=', 0)->count();
        $visiblesSinPrecio = (clone $visibles)->where('precio_unitario', '<=', 0)->count();

        $this->line("Visibles en el catálogo: {$visibles->count()}");
        $this->line("Visibles sin imagen: {$visiblesSinImagen}");
        $this->line("Visibles sin descripción: {$visiblesSinDescripcion}");
        $this->line("Visibles agotados: {$visiblesAgotados}");
        $this->line("Visibles sin precio: {$visiblesSinPrecio}");

        $this->line('');
        $this->line('Fotos de la galería');

        [$filasSinArchivo, $archivosSinFila, $productosSinFila, $sueltos] = $this->fotos();

        $this->line("Filas de la galería con archivo faltante: {$filasSinArchivo->count()}");
        $this->line("Archivos en disco sin fila: {$archivosSinFila->count()}");
        $this->line("  Sueltas en productos/ (formato viejo): {$sueltos->count()}");
        $this->line("  Productos con archivos sin fila: {$productosSinFila->count()}");

        foreach ($filasSinArchivo->take(5) as $imagen) {
            $this->line("  Falta el archivo de la imagen {$imagen->id}: {$imagen->path}");
        }

        if ($productosSinFila->isNotEmpty()) {
            $this->line('  Revisar el producto: '.$productosSinFila->take(10)->implode(', '));
        }

        $this->line('');
        $this->line('Tasas de error');

        $abandonados = Venta::query()
            ->where('origen', 'web')
            ->where('estado', 'Pendiente')
            ->where('created_at', '<', now()->subDay())
            ->count();

        $devolucionesFrenadas = Devolucion::query()
            ->where('estado', 'pendiente')
            ->where('created_at', '<', now()->subDay())
            ->count();

        $ventas = Venta::query()->where('created_at', '>=', $desde)->count();
        $canceladas = Venta::query()
            ->where('created_at', '>=', $desde)
            ->where('estado', 'Cancelada')
            ->count();

        $tasa = $ventas > 0 ? round($canceladas / $ventas * 100, 1) : 0.0;

        $this->line("Pedidos web con más de 24 h sin pagar: {$abandonados}");
        $this->line("Devoluciones pendientes con más de 24 h: {$devolucionesFrenadas}");
        $this->line("Ventas canceladas: {$canceladas} de {$ventas} ({$tasa} %)");

        return self::SUCCESS;
    }

    /**
     * Cruza la tabla `producto_imagenes` con la carpeta `productos/` del disco
     * público.
     *
     * Solo mira el original: el thumbnail falta en las fotos legacy y en las
     * de seeder, y la vista cae al original. Eso no es un error.
     *
     * Separa las fotos sueltas en la raíz de `productos/` (formato viejo, sin
     * carpeta de producto) de las que sí están en una carpeta de producto.
     *
     * @return array{0: Collection<int, ProductoImagen>, 1: Collection<int, string>, 2: Collection<int, string>, 3: Collection<int, string>}
     */
    private function fotos(): array
    {
        $disco = Storage::disk('public');

        $imagenes = ProductoImagen::query()->get(['id', 'producto_id', 'path']);

        $filasSinArchivo = $imagenes
            ->reject(fn (ProductoImagen $imagen): bool => $disco->exists($imagen->path))
            ->values();

        // Rutas con fila: el original y su thumbnail.
        $conocidas = $imagenes
            ->flatMap(fn (ProductoImagen $imagen): array => [$imagen->path, $imagen->pathThumbnail()])
            ->flip();

        $archivosSinFila = collect($disco->allFiles('productos'))
            ->reject(fn (string $ruta): bool => $conocidas->has($ruta))
            ->values();

        // La carpeta de cada producto es `productos/{id}/...`. Si el segundo
        // segmento no es un número, la foto está suelta en la raíz.
        [$sueltos, $enCarpetas] = $archivosSinFila->partition(
            fn (string $ruta): bool => ! ctype_digit(explode('/', $ruta)[1] ?? '')
        );

        $productosSinFila = $enCarpetas
            ->map(fn (string $ruta): string => explode('/', $ruta)[1])
            ->unique()
            ->values();

        return [$filasSinArchivo, $archivosSinFila, $productosSinFila, $sueltos->values()];
    }
}
