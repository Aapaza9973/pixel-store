<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Categoria;
use App\Models\Producto;
use Illuminate\Http\Response;

/**
 * Sitemap público para buscadores.
 *
 * Solo incluye lo que un visitante anónimo puede ver: la home, el catálogo (con
 * su paginación), las categorías con productos visibles, las fichas de esos
 * productos y las páginas legales. Nada del panel.
 */
class SitemapController extends Controller
{
    public function __invoke(): Response
    {
        $productos = Producto::query()
            ->visible()
            ->orderByDesc('updated_at')
            ->get(['slug', 'updated_at', 'categoria_id']);

        // Solo categorías que de verdad tienen productos visibles.
        $categorias = Categoria::query()
            ->whereIn('id', $productos->pluck('categoria_id')->filter()->unique())
            ->orderBy('nombre')
            ->get(['id', 'nombre']);

        $porPagina = CatalogoController::POR_PAGINA;
        $totalPaginas = (int) ceil($productos->count() / $porPagina);

        $productosPorCategoria = $productos->groupBy('categoria_id');

        $paginasCategorias = $categorias->mapWithKeys(
            static fn (Categoria $categoria): array => [
                $categoria->id => (int) ceil(
                    $productosPorCategoria->get($categoria->id, collect())->count() / $porPagina
                ),
            ]
        );

        return response()
            ->view('sitemap', [
                'productos' => $productos,
                'categorias' => $categorias,
                'totalPaginas' => $totalPaginas,
                'paginasCategorias' => $paginasCategorias,
            ])
            ->header('Content-Type', 'application/xml; charset=UTF-8');
    }
}
