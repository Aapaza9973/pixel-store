@extends('layouts.public')

@section('robots', 'noindex, nofollow')

@section('title', 'Pagar pedido')

@section('content')
@php
    $numero = str_pad((string) $venta->id, 6, '0', STR_PAD_LEFT);
    $pendiente = $venta->estado === 'Pendiente';
@endphp

<div class="mx-auto max-w-2xl space-y-6">

    @if ($simulado)
        <div class="rounded-obsidian-xl border border-amber-500/25 bg-amber-500/10 p-4">
            <p class="font-label-sm text-label-sm uppercase tracking-[0.18em] text-amber-300">Modo simulación</p>
            <p class="mt-1 font-body-sm text-body-sm text-amber-200/90">
                Esto no cobra dinero real: es una pasarela de prueba para validar el flujo.
                El cobro real lo procesa {{ $pasarela->nombre() }} cuando la tienda está en producción.
            </p>
        </div>
    @else
        <div class="rounded-obsidian-xl border border-outline-variant/30 bg-surface-container-low/40 p-4">
            <p class="font-label-sm text-label-sm uppercase tracking-[0.18em] text-outline">Pago en línea</p>
            <p class="mt-1 font-body-sm text-body-sm text-on-surface-variant">
                Te llevamos al checkout de {{ $pasarela->nombre() }}. El pedido se marca como pagado
                cuando el banco confirma la operación, no al volver del checkout.
            </p>
        </div>
    @endif

    <div class="rounded-obsidian-xl border border-outline-variant/30 bg-surface-container-lowest/60 p-6 backdrop-blur-xl">
        <p class="font-label-sm text-label-sm uppercase tracking-[0.18em] text-outline">Pedido</p>
        <h1 class="mt-1 font-headline-md text-headline-md text-on-surface">#{{ $numero }}</h1>

        <p class="mt-3 font-body-md text-body-md text-on-surface-variant">
            Total a pagar:
            <span class="font-headline-sm text-headline-sm tabular-nums text-on-surface">
                {{ \App\Support\Dinero::formatear((float) $venta->total) }}
            </span>
        </p>

        <ul class="mt-4 space-y-1 font-body-sm text-body-sm text-on-surface-variant">
            @foreach ($venta->detalles as $detalle)
                <li class="flex justify-between gap-4">
                    <span>{{ $detalle->producto?->nombre ?? 'Producto' }} × {{ $detalle->cantidad }}</span>
                    <span class="tabular-nums">{{ \App\Support\Dinero::formatear((float) $detalle->precio_unitario * $detalle->cantidad) }}</span>
                </li>
            @endforeach
        </ul>

        @if ($pendiente)
            <form method="POST" action="{{ route('pedido.pagar', ['venta' => $venta->id, 'token' => $token]) }}" class="mt-6">
                @csrf
                <button type="submit"
                        class="w-full rounded-obsidian-lg bg-primary-container px-4 py-3 font-body-md font-medium text-on-primary-container transition hover:bg-primary-container/90">
                    @if ($simulado)
                        Pagar {{ \App\Support\Dinero::formatear((float) $venta->total) }} (simulado)
                    @else
                        Pagar {{ \App\Support\Dinero::formatear((float) $venta->total) }} con {{ $pasarela->nombre() }}
                    @endif
                </button>
            </form>

            <p class="mt-4 text-center font-body-sm text-body-sm text-on-surface-variant">
                ¿Ya transferiste?
                <a href="{{ route('pedido.comprobante.form', ['venta' => $venta->id, 'token' => $token]) }}"
                   class="text-secondary transition hover:text-on-surface">Subí el comprobante</a>.
            </p>
        @else
            <p class="mt-6 rounded-obsidian-lg border border-emerald-500/25 bg-emerald-500/10 px-4 py-3 font-body-sm text-body-sm text-emerald-300">
                Este pedido ya está {{ mb_strtolower($venta->estado) }}. No hace falta pagarlo de nuevo.
            </p>
        @endif
    </div>

    <a href="{{ route('catalogo.index') }}" class="inline-block font-body-sm text-body-sm text-secondary transition hover:text-on-surface">
        ← Volver al catálogo
    </a>
</div>
@endsection
