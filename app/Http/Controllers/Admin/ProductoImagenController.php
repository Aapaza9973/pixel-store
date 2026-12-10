<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Producto;
use App\Models\ProductoImagen;
use App\Services\ProductoImagenService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Galería de imágenes de producto.
 *
 * Se mantiene separado de ProductoController para no mezclar el CRUD de
 * producto con la subida de archivos. Los archivos y las filas los maneja
 * App\Services\ProductoImagenService.
 */
class ProductoImagenController extends Controller
{
    public function __construct(private readonly ProductoImagenService $imagenes) {}

    public function store(Request $request, Producto $producto): RedirectResponse
    {
        $this->authorize('update', $producto);

        $request->validate([
            'imagenes' => ['required', 'array', 'max:5'],
            'imagenes.*' => ['image', 'max:4096'],
        ], [
            'imagenes.required' => 'Seleccione al menos una imagen.',
            'imagenes.max' => 'Puede subir hasta 5 imágenes por vez.',
            'imagenes.*.image' => 'Cada archivo debe ser una imagen válida.',
            'imagenes.*.max' => 'Cada imagen no puede superar 4 MB.',
        ]);

        // La primera foto de una galería vacía queda como principal.
        $hayPrincipal = $producto->imagenesGaleria()->where('es_principal', true)->exists();

        foreach ($request->file('imagenes') as $archivo) {
            $this->imagenes->agregar($producto, $archivo, ! $hayPrincipal);

            $hayPrincipal = true;
        }

        return back()->with('success', 'Imágenes cargadas correctamente.');
    }

    /**
     * Marca una foto de la galería como principal. No borra ninguna foto.
     */
    public function principal(Producto $producto, ProductoImagen $imagen): RedirectResponse
    {
        $this->authorize('update', $producto);

        abort_unless($imagen->producto_id === $producto->id, 404);

        $this->imagenes->marcarPrincipal($producto, $imagen);

        return back()->with('success', 'Foto principal actualizada.');
    }

    public function destroy(Producto $producto, ProductoImagen $imagen): RedirectResponse
    {
        $this->authorize('update', $producto);

        abort_unless($imagen->producto_id === $producto->id, 404);

        $this->imagenes->eliminar($producto, $imagen);

        return back()->with('success', 'Imagen eliminada.');
    }
}
