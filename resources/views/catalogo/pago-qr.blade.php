@extends('layouts.public')

@section('robots', 'noindex, nofollow')

@section('title', 'Pagar pedido con QR')

@section('content')
@php
    $numero = str_pad((string) $venta->id, 6, '0', STR_PAD_LEFT);
    $imagen = $qr['imagen'] ?? null;
    $codigo = $qr['codigo'] ?? null;
    $aviso = $qr['aviso'] ?? null;
@endphp

<div class="mx-auto max-w-2xl space-y-6">

    {{-- El checkout hospedado no existe en este caso: el QR se paga desde acá. --}}
    <div class="rounded-obsidian-xl border border-outline-variant/30 bg-surface-container-low/40 p-4">
        <p class="font-label-sm text-label-sm uppercase tracking-[0.18em] text-outline">Pago con {{ $pasarela->nombre() }}</p>
        <p class="mt-1 font-body-sm text-body-sm text-on-surface-variant">
            Escaneá el código con la app de tu banco. El pedido se marca como pagado cuando el banco
            confirma la operación, no al escanear.
        </p>
    </div>

    <div class="rounded-obsidian-xl border border-outline-variant/30 bg-surface-container-lowest/60 p-6 text-center backdrop-blur-xl">
        <p class="font-label-sm text-label-sm uppercase tracking-[0.18em] text-outline">Pedido</p>
        <h1 class="mt-1 font-headline-md text-headline-md text-on-surface">#{{ $numero }}</h1>

        <p class="mt-3 font-body-md text-body-md text-on-surface-variant">
            Total a pagar:
            <span class="font-headline-sm text-headline-sm tabular-nums text-on-surface">
                {{ \App\Support\Dinero::formatear((float) $venta->total) }}
            </span>
        </p>

        @if ($imagen !== null)
            <img src="{{ $imagen }}"
                 alt="Código QR para pagar el pedido #{{ $numero }}"
                 width="280" height="280"
                 class="mx-auto mt-6 rounded-obsidian-lg border border-outline-variant/30 bg-surface-container-lowest p-3">
        @elseif ($codigo !== null)
            <p class="mt-6 break-all rounded-obsidian-lg border border-outline-variant/30 bg-surface-container-low px-4 py-3 font-label-md text-label-md tracking-tight text-on-surface">
                {{ $codigo }}
            </p>
        @endif

        @if ($aviso !== null)
            <p class="mt-4 rounded-obsidian-lg border border-amber-500/25 bg-amber-500/10 px-4 py-3 text-left font-body-sm text-body-sm text-amber-200/90">
                {{ $aviso }}
            </p>
        @endif

        <a href="{{ route('pedido.pago.retorno', ['venta' => $venta->id, 'token' => $token]) }}"
           class="mt-6 inline-flex items-center rounded-obsidian-lg bg-primary-container px-4 py-2.5 font-body-md text-body-md font-medium text-on-primary-container transition hover:bg-primary-container/90 focus-visible:ring-2 focus-visible:ring-primary-container/60">
            Ya pagué, consultar estado
        </a>

        <p class="mt-4 font-body-sm text-body-sm text-on-surface-variant">
            ¿Ya transferiste?
            <a href="{{ route('pedido.comprobante.form', ['venta' => $venta->id, 'token' => $token]) }}"
               class="text-secondary transition hover:text-on-surface">Subí el comprobante</a>.
        </p>
    </div>

    <a href="{{ route('catalogo.index') }}" class="inline-block font-body-sm text-body-sm text-secondary transition hover:text-on-surface">
        ← Volver al catálogo
    </a>
</div>
@endsection
