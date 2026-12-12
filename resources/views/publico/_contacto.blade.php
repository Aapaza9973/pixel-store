{{--
    Bloque de contacto de las páginas legales. Los datos viven en
    config/tienda.php: el pie del catálogo usa la misma fuente.
--}}
@php
    $enlaceContacto = 'inline-flex min-h-[44px] items-center text-secondary underline-offset-2 hover:underline focus:outline-hidden focus-visible:ring-2 focus-visible:ring-primary-container/60';
@endphp

<section id="contacto" aria-labelledby="contacto-titulo"
         class="rounded-obsidian-lg border border-outline-variant/30 bg-surface-container-low/40 p-5">
    <h2 id="contacto-titulo" class="font-label-sm text-label-sm uppercase tracking-[0.18em] text-outline">
        Contacto
    </h2>
    <p class="mt-2 font-body-md text-body-md leading-relaxed text-on-surface-variant">
        Escribinos por WhatsApp o por correo.
    </p>
    <ul class="mt-3 flex flex-col font-body-md text-body-md">
        <li>
            <a href="{{ config('tienda.whatsapp_url') }}" target="_blank" rel="noopener"
               class="gap-1.5 {{ $enlaceContacto }}">
                <span>WhatsApp</span>
                <span class="tabular-nums">{{ config('tienda.whatsapp') }}</span>
            </a>
        </li>
        <li>
            <a href="mailto:{{ config('tienda.email') }}" class="{{ $enlaceContacto }}">
                {{ config('tienda.email') }}
            </a>
        </li>
    </ul>
</section>
