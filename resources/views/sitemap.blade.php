<?php echo '<?xml version="1.0" encoding="UTF-8"?>'."\n"; ?>
<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">
    <url>
        <loc>{{ route('home') }}</loc>
        <changefreq>daily</changefreq>
        <priority>1.0</priority>
    </url>
    <url>
        <loc>{{ route('catalogo.index') }}</loc>
        <changefreq>daily</changefreq>
        <priority>0.9</priority>
    </url>

    {{-- Paginación del catálogo general --}}
    @for ($pagina = 2; $pagina <= $totalPaginas; $pagina++)
        <url>
            <loc>{{ route('catalogo.index', ['page' => $pagina]) }}</loc>
            <changefreq>daily</changefreq>
            <priority>0.8</priority>
        </url>
    @endfor

    {{-- Categorías con productos visibles y su paginación --}}
    @foreach ($categorias as $categoria)
        <url>
            <loc>{{ route('catalogo.index', ['categoria_id' => $categoria->id]) }}</loc>
            <changefreq>daily</changefreq>
            <priority>0.8</priority>
        </url>

        @for ($pagina = 2; $pagina <= ($paginasCategorias[$categoria->id] ?? 1); $pagina++)
            <url>
                <loc>{{ route('catalogo.index', ['categoria_id' => $categoria->id, 'page' => $pagina]) }}</loc>
                <changefreq>daily</changefreq>
                <priority>0.7</priority>
            </url>
        @endfor
    @endforeach

    @foreach ($productos as $producto)
        <url>
            <loc>{{ route('catalogo.producto', $producto->slug) }}</loc>
            @if ($producto->updated_at)
                <lastmod>{{ $producto->updated_at->toAtomString() }}</lastmod>
            @endif
            <changefreq>weekly</changefreq>
            <priority>0.7</priority>
        </url>
    @endforeach
</urlset>
