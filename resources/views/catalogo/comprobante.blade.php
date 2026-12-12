@extends('layouts.public')

@section('robots', 'noindex, nofollow')

@section('title', 'Subir comprobante')

@section('content')
@php
    $numero = str_pad((string) $venta->id, 6, '0', STR_PAD_LEFT);
    $pendiente = $venta->estado === 'Pendiente';

    $claseEstado = match ($comprobante?->estado) {
        'Aprobado' => 'border-emerald-500/25 bg-emerald-500/10 text-emerald-400',
        'Rechazado' => 'border-error/50 bg-error/10 text-error',
        'Pendiente' => 'border-amber-500/25 bg-amber-500/10 text-amber-400',
        default => 'border-outline-variant/30 bg-surface-container-low text-on-surface-variant',
    };
@endphp

<div class="mx-auto max-w-2xl space-y-6">

    @if ($enviado)
        <div class="rounded-obsidian-xl border border-emerald-500/25 bg-emerald-500/10 p-4">
            <p class="font-label-sm text-label-sm uppercase tracking-[0.18em] text-emerald-400">Comprobante recibido</p>
            <p class="mt-1 font-body-sm text-body-sm text-emerald-200/90">
                Lo revisamos y te avisamos por correo cuando el pago quede confirmado.
                No hace falta enviarlo de nuevo.
            </p>
        </div>
    @endif

    @if ($error)
        <div class="rounded-obsidian-xl border border-error/50 bg-error/10 p-4">
            <p class="font-label-sm text-label-sm uppercase tracking-[0.18em] text-error">No pudimos tomar el comprobante</p>
            <p class="mt-1 font-body-sm text-body-sm text-error">{{ $error }}</p>
        </div>
    @endif

    <div class="rounded-obsidian-xl border border-outline-variant/30 bg-surface-container-lowest/60 p-6 backdrop-blur-xl">
        <p class="font-label-sm text-label-sm uppercase tracking-[0.18em] text-outline">Pedido</p>
        <div class="mt-1 flex flex-wrap items-center justify-between gap-3">
            <h1 class="font-headline-md text-headline-md text-on-surface">#{{ $numero }}</h1>

            @if ($comprobante)
                <span class="inline-flex items-center gap-1.5 rounded-obsidian border px-2 py-1 font-label-sm text-label-sm uppercase tracking-[0.14em] {{ $claseEstado }}">
                    <span class="h-1.5 w-1.5 rounded-full bg-current"></span>
                    Comprobante {{ mb_strtolower($comprobante->estado) }}
                </span>
            @endif
        </div>

        <p class="mt-3 font-body-md text-body-md text-on-surface-variant">
            Total a transferir:
            <span class="font-headline-sm text-headline-sm tabular-nums text-on-surface">
                {{ \App\Support\Dinero::formatear((float) $venta->total) }}
            </span>
        </p>

        @if (! $pendiente)
            <p class="mt-5 rounded-obsidian-lg border border-outline-variant/30 bg-surface-container-low px-4 py-3 font-body-sm text-body-sm text-on-surface-variant">
                Este pedido ya está {{ mb_strtolower($venta->estado) }}. Si necesitás enviar algo, escribinos con el número de pedido.
            </p>
        @else
            <form method="POST"
                  action="{{ route('pedido.comprobante', ['venta' => $venta->id, 'token' => $token]) }}"
                  enctype="multipart/form-data"
                  class="mt-6 space-y-4">
                @csrf

                <div>
                    <label for="comprobante" class="block font-label-sm text-label-sm uppercase tracking-[0.18em] text-outline">
                        Foto o PDF de la transferencia
                    </label>
                    <input type="file" name="comprobante" id="comprobante"
                           accept="image/jpeg,image/png,application/pdf"
                           class="mt-2 block w-full cursor-pointer rounded-obsidian-lg border border-outline-variant/40 bg-surface-container-low px-3 py-2.5 font-body-sm text-body-sm text-on-surface-variant file:mr-3 file:rounded-obsidian file:border-0 file:bg-primary-container file:px-3 file:py-1.5 file:font-label-md file:text-label-md file:text-on-primary-container focus:outline-hidden focus-visible:ring-2 focus-visible:ring-primary-container/60">
                    <p class="mt-1.5 font-body-sm text-body-sm text-outline">JPG, PNG o PDF. Máximo 5 MB.</p>

                    @error('comprobante')
                        <p class="mt-1.5 font-body-sm text-body-sm text-error" role="alert">{{ $message }}</p>
                    @enderror
                </div>

                <button type="submit"
                        class="w-full rounded-obsidian-lg bg-primary-container px-4 py-3 font-body-md font-medium text-on-primary-container transition hover:bg-primary-container/90">
                    Enviar comprobante
                </button>
            </form>

            <p class="mt-4 font-body-sm text-body-sm text-on-surface-variant">
                Si preferís pagar en línea,
                <a href="{{ route('pedido.pagar.form', ['venta' => $venta->id, 'token' => $token]) }}"
                   class="text-secondary transition hover:text-on-surface">volvé a la pantalla de pago</a>.
            </p>
        @endif
    </div>

    <a href="{{ route('catalogo.index') }}"
       class="inline-flex items-center rounded-obsidian-lg border border-outline-variant/30 px-4 py-2.5 font-body-md text-body-md font-medium text-on-surface-variant transition hover:text-on-surface">
        Volver al catálogo
    </a>
</div>
@endsection
