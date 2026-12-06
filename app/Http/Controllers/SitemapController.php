<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Producto;
use App\Models\Categoria;
use Illuminate\Http\Response;

/**
 * Sitemap público para buscadores.
 *
 *  Incluye inicio, catálogo, categorías,
 * páginas del catálogo y fichas de productos visibles.
 */
class SitemapController extends Controller
{
    public function __invoke(): Response
    {
        // Obtener únicamente productos visibles.
        $productos = Producto::query()
            ->visible()
            ->orderByDesc('updated_at')
            ->get([
                'slug',
                'updated_at',
                'categoria_id',
            ]);

        // Obtener categorías con productos visibles.
        $categorias = Categoria::query()
            ->whereIn(
                'id',
                $productos->pluck('categoria_id')
                    ->filter()
                    ->unique()
                    ->values()
            )
            ->orderBy('nombre')
            ->get(['id', 'nombre']);

        // Calcular la cantidad de páginas del catálogo.
        $porPagina = CatalogoController::POR_PAGINA;

        $totalPaginas = (int) ceil(
            $productos->count() / $porPagina
        );

        // Calcular las páginas de cada categoría.
        $productosPorCategoria = $productos
            ->groupBy('categoria_id');

        $paginasCategorias = $categorias->mapWithKeys(
            function ($categoria) use (
                $productosPorCategoria,
                $porPagina
            ) {
                $cantidad = $productosPorCategoria
                    ->get($categoria->id, collect())
                    ->count();

                return [
                    $categoria->id => (int) ceil(
                        $cantidad / $porPagina
                    ),
                ];
            }
        );

        return response()
            ->view('sitemap', [
                'productos' => $productos,
                'categorias' => $categorias,
                'totalPaginas' => $totalPaginas,
                'paginasCategorias' => $paginasCategorias,
            ])
            ->header(
                'Content-Type',
                'application/xml; charset=UTF-8'
            );
    }
}