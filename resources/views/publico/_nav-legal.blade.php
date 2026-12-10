{{--
    Índice lateral de las páginas legales. Recibe `$actual` con la clave de la
    página que se está viendo (terminos | privacidad | devoluciones).
--}}
@php
    $paginasLegales = [
        'terminos' => ['etiqueta' => 'Términos y condiciones', 'ruta' => 'legal.terminos'],
        'privacidad' => ['etiqueta' => 'Política de privacidad', 'ruta' => 'legal.privacidad'],
        'devoluciones' => ['etiqueta' => 'Devoluciones y garantías', 'ruta' => 'legal.devoluciones'],
    ];
@endphp

<aside class="lg:sticky lg:top-24">
    <div class="rounded-obsidian-xl border border-outline-variant/30 bg-surface-container-lowest/60 p-5 backdrop-blur-xl">
        <p class="font-label-sm text-label-sm uppercase tracking-[0.18em] text-outline">
            Páginas legales
        </p>

        <nav class="mt-3 space-y-1" aria-label="Páginas legales">
            @foreach ($paginasLegales as $clave => $pagina)
                <a href="{{ route($pagina['ruta']) }}"
                   @if ($clave === $actual) aria-current="page" @endif
                   class="block rounded-obsidian px-3 py-2 font-body-sm text-body-sm transition
                          {{ $clave === $actual
                              ? 'border border-outline-variant/30 bg-surface-container-low text-on-surface'
                              : 'text-on-surface-variant hover:bg-surface-container-low/50 hover:text-on-surface' }}">
                    {{ $pagina['etiqueta'] }}
                </a>
            @endforeach
        </nav>

        <div class="mt-4 space-y-2 border-t border-outline-variant/15 pt-3">
            <p class="font-label-sm text-label-sm text-outline">
                Actualizado el 8 de diciembre de 2026
            </p>
            <p class="font-body-sm text-body-sm text-on-surface-variant">
                Para consultas sobre un pedido, respondé el correo de confirmación o abrí
                <a href="{{ route('pedido.mi') }}" class="text-secondary underline-offset-2 hover:underline">Mi pedido</a>.
            </p>
        </div>
    </div>
</aside>
