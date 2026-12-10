@extends('layouts.public')

@section('robots', 'noindex, nofollow')

@section('title', 'Solicitar cotización')

@section('content')
@php
    $inputClass = 'mt-1.5 w-full rounded-obsidian border border-outline-variant/40 bg-surface-container-low px-3 py-2 font-body-sm text-body-sm text-on-surface transition focus:border-primary-container focus:outline-none focus:ring-2 focus:ring-primary-container/25';
    $labelClass = 'font-label-sm text-label-sm uppercase tracking-[0.18em] text-outline';
@endphp

<div class="mx-auto max-w-5xl space-y-6">

    <nav aria-label="Migas de pan" class="flex items-center gap-2 font-label-sm text-label-sm uppercase tracking-[0.18em] text-outline">
        <a href="{{ route('home') }}" class="transition hover:text-on-surface">Inicio</a>
        <span aria-hidden="true">/</span>
        <a href="{{ route('catalogo.index') }}" class="transition hover:text-on-surface">Catálogo</a>
        <span aria-hidden="true">/</span>
        <span class="text-on-surface">Cotización</span>
    </nav>

    <header class="border-b border-outline-variant/30 pb-4">
        <p class="{{ $labelClass }}">Pixel Store</p>
        <h1 class="mt-1 font-headline-lg text-headline-lg text-on-surface">Solicitar cotización</h1>
        <p class="mt-1 font-body-sm text-body-sm text-on-surface-variant">
            Armá tu lista con productos del catálogo y dejanos tus datos. Te enviamos
            la cotización con el precio vigente y te contactamos para coordinar la compra.
        </p>
    </header>

    {{-- Lista vacía --}}
    <template x-if="cotizacion.length === 0">
        <div class="rounded-obsidian-xl border border-outline-variant/30 bg-surface-container-lowest/60 p-10 text-center backdrop-blur-xl">
            <p class="font-headline-sm text-headline-sm text-on-surface">Todavía no agregaste productos.</p>
            <p class="mt-1 font-body-sm text-body-sm text-on-surface-variant">
                En el catálogo usá el botón «Cotizar» de cada producto para sumarlo a la lista.
            </p>
            <a href="{{ route('catalogo.index') }}"
               class="mt-4 inline-flex items-center rounded-obsidian-lg bg-primary-container px-4 py-2 font-label-sm text-label-sm uppercase tracking-[0.18em] text-on-primary-container transition hover:bg-primary-container/90">
                Ver catálogo
            </a>
        </div>
    </template>

    <form method="POST" action="{{ route('cotizacion.store') }}"
          x-show="cotizacion.length > 0" x-cloak
          x-on:submit.prevent="enviarCotizacion($el)"
          class="grid grid-cols-1 gap-6 lg:grid-cols-[1fr_320px]">
        @csrf

        <div class="space-y-4">

            {{-- Productos elegidos --}}
            <section class="rounded-obsidian-xl border border-outline-variant/30 bg-surface-container-lowest/60 p-5 backdrop-blur-xl">
                <h2 class="font-headline-sm text-headline-sm text-on-surface">Productos</h2>

                <ul class="mt-4 divide-y divide-outline-variant/20">
                    <template x-for="(item, index) in cotizacion" :key="item.producto_id">
                        <li class="flex items-start gap-3 py-3">
                            <template x-if="item.imagen">
                                <img x-bind:src="item.imagen" x-bind:alt="item.nombre"
                                     class="h-14 w-14 flex-shrink-0 rounded-obsidian object-cover">
                            </template>

                            <div class="min-w-0 flex-1">
                                <a x-bind:href="`/producto/${item.slug}`"
                                   class="line-clamp-2 font-body-sm text-body-sm text-on-surface transition hover:text-secondary"
                                   x-text="item.nombre"></a>
                                <p class="mt-0.5 font-label-md text-label-md tabular-nums text-on-surface-variant"
                                   x-text="formato(item.precio)"></p>

                                <div class="mt-2 flex items-center gap-2">
                                    <button type="button" x-on:click="cambiarCantidadCotizacion(index, -1)"
                                            aria-label="Quitar una unidad"
                                            class="h-7 w-7 rounded-obsidian border border-outline-variant/40 font-label-md text-label-md text-on-surface transition hover:border-primary-container/50">−</button>
                                    <span class="min-w-[2rem] text-center font-label-md text-label-md tabular-nums text-on-surface"
                                          x-text="item.cantidad"></span>
                                    <button type="button" x-on:click="cambiarCantidadCotizacion(index, 1)"
                                            x-bind:disabled="item.cantidad >= 100" aria-label="Agregar una unidad"
                                            class="h-7 w-7 rounded-obsidian border border-outline-variant/40 font-label-md text-label-md text-on-surface transition hover:border-primary-container/50 disabled:cursor-not-allowed disabled:opacity-40">+</button>

                                    <button type="button" x-on:click="quitarCotizacion(index)"
                                            class="ml-auto font-label-sm text-label-sm uppercase tracking-[0.14em] text-error transition hover:text-error/80">
                                        Quitar
                                    </button>
                                </div>
                            </div>

                            <p class="font-label-md text-label-md tabular-nums text-on-surface"
                               x-text="formato(item.precio * item.cantidad)"></p>
                        </li>
                    </template>
                </ul>

                <button type="button" x-on:click="vaciarCotizacion()"
                        class="mt-3 font-label-sm text-label-sm uppercase tracking-[0.14em] text-on-surface-variant transition hover:text-error">
                    Vaciar lista
                </button>
            </section>

            {{-- Datos del cliente --}}
            <section class="space-y-4 rounded-obsidian-xl border border-outline-variant/30 bg-surface-container-lowest/60 p-5 backdrop-blur-xl">
                <h2 class="font-headline-sm text-headline-sm text-on-surface">Tus datos</h2>

                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div class="sm:col-span-2">
                        <label for="nombre" class="{{ $labelClass }}">Nombre completo</label>
                        <input id="nombre" name="nombre" type="text" required maxlength="255"
                               autocomplete="name" value="{{ old('nombre') }}" class="{{ $inputClass }}">
                        @error('nombre')
                            <p class="mt-1 font-body-sm text-body-sm text-error">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="nit_ci" class="{{ $labelClass }}">NIT / CI (opcional)</label>
                        <input id="nit_ci" name="nit_ci" type="text" maxlength="20"
                               value="{{ old('nit_ci') }}" class="{{ $inputClass }}">
                        @error('nit_ci')
                            <p class="mt-1 font-body-sm text-body-sm text-error">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="telefono" class="{{ $labelClass }}">Teléfono</label>
                        <input id="telefono" name="telefono" type="tel" required minlength="7" maxlength="30"
                               autocomplete="tel" value="{{ old('telefono') }}" class="{{ $inputClass }}">
                        @error('telefono')
                            <p class="mt-1 font-body-sm text-body-sm text-error">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="sm:col-span-2">
                        <label for="email" class="{{ $labelClass }}">Correo electrónico (opcional)</label>
                        <input id="email" name="email" type="email" maxlength="255"
                               autocomplete="email" value="{{ old('email') }}" class="{{ $inputClass }}">
                        <p class="mt-1 font-body-sm text-body-sm text-outline">
                            Si lo dejás, te enviamos una copia de la cotización.
                        </p>
                        @error('email')
                            <p class="mt-1 font-body-sm text-body-sm text-error">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="sm:col-span-2">
                        <label for="notas" class="{{ $labelClass }}">Comentarios (opcional)</label>
                        <textarea id="notas" name="notas" rows="3" maxlength="1000"
                                  placeholder="Por ejemplo: armado de PC, fecha de compra o forma de pago."
                                  class="{{ $inputClass }}">{{ old('notas') }}</textarea>
                        @error('notas')
                            <p class="mt-1 font-body-sm text-body-sm text-error">{{ $message }}</p>
                        @enderror
                    </div>
                </div>

                @if (session('error'))
                    <p class="rounded-obsidian border border-error/40 bg-error/10 px-3 py-2 font-body-sm text-body-sm text-error">
                        {{ session('error') }}
                    </p>
                @endif
            </section>
        </div>

        {{-- Resumen --}}
        <aside class="space-y-4 self-start rounded-obsidian-xl border border-outline-variant/30 bg-surface-container-lowest/60 p-5 backdrop-blur-xl lg:sticky lg:top-0">
            <h2 class="font-headline-sm text-headline-sm text-on-surface">Resumen</h2>

            <ul class="space-y-2 border-b border-outline-variant/20 pb-3">
                <template x-for="item in cotizacion" :key="item.producto_id">
                    <li class="flex items-start justify-between gap-3">
                        <span class="font-body-sm text-body-sm text-on-surface-variant">
                            <span x-text="item.nombre"></span>
                            <span class="text-outline" x-text="` × ${item.cantidad}`"></span>
                        </span>
                        <span class="font-label-md text-label-md tabular-nums text-on-surface"
                              x-text="formato(item.precio * item.cantidad)"></span>
                    </li>
                </template>
            </ul>

            <div class="flex items-baseline justify-between">
                <span class="{{ $labelClass }}">Total estimado</span>
                <span class="font-headline-sm text-headline-sm tabular-nums text-on-surface"
                      x-text="formato(cotizacionSubtotal)"></span>
            </div>

            <p class="font-body-sm text-body-sm text-outline">
                El precio final lo confirma un asesor. La cotización vence a los
                {{ config('politicas.validez_cotizacion_dias') }} días.
            </p>

            <p x-show="cotizacionError" x-cloak x-text="cotizacionError"
               class="rounded-obsidian border border-error/40 bg-error/10 px-3 py-2 font-body-sm text-body-sm text-error"></p>

            <button type="submit" x-bind:disabled="enviandoCotizacion"
                    class="flex w-full items-center justify-center rounded-obsidian-lg bg-primary-container px-4 py-2.5 font-body-md text-body-md font-medium text-on-primary-container transition hover:bg-primary-container/90 disabled:cursor-not-allowed disabled:opacity-60">
                <span x-show="! enviandoCotizacion">Pedir cotización</span>
                <span x-show="enviandoCotizacion" x-cloak>Enviando…</span>
            </button>

            <a href="{{ route('catalogo.index') }}"
               class="block text-center font-label-sm text-label-sm uppercase tracking-[0.14em] text-secondary transition hover:text-on-surface">
                Seguir mirando el catálogo
            </a>
        </aside>
    </form>
</div>
@endsection
