@extends('layouts.public')

@section('robots', 'noindex, nofollow')

@section('title', 'Mi pedido')

@section('content')
<div class="mx-auto max-w-3xl space-y-6"
     x-data="{ pedido: {{ json_encode(old('pedido', $pedido)) }}, token: {{ json_encode(old('token', $token)) }} }"
     x-init="
         if (pedido === '' || token === '') {
             try {
                 const guardado = JSON.parse(localStorage.getItem('pixelstore.pedido') || 'null');
                 if (guardado) {
                     pedido = pedido || String(guardado.pedido || '');
                     token = token || String(guardado.token || '');
                 }
             } catch (e) {
                 // Navegación privada o dato corrupto: se escribe a mano.
             }
         }
     ">

    <nav class="flex items-center gap-2 font-label-sm text-label-sm uppercase tracking-[0.18em] text-outline">
        <a href="{{ route('home') }}" class="transition hover:text-on-surface">Inicio</a>
        <span>/</span>
        <span class="text-on-surface">Mi pedido</span>
    </nav>

    <div class="rounded-obsidian-xl border border-outline-variant/30 bg-surface-container-lowest/60 p-6 backdrop-blur-xl">
        <h1 class="font-headline-lg text-headline-lg text-on-surface">Mi pedido</h1>
        <p class="mt-2 font-body-sm text-body-sm text-on-surface-variant">
            Ingresá el número de pedido y el código que viene en los enlaces del correo
            de confirmación (confirmar o cancelar).
        </p>

        <form method="GET" action="{{ route('pedido.mi') }}" class="mt-5 grid grid-cols-1 gap-4 sm:grid-cols-[minmax(0,1fr)_minmax(0,2fr)_auto]">
            <div>
                <label for="pedido" class="block font-label-sm text-label-sm uppercase tracking-[0.18em] text-outline">Número de pedido</label>
                <input id="pedido" name="pedido" type="text" inputmode="numeric" required
                       x-model="pedido" value="{{ old('pedido', $pedido) }}" placeholder="000123"
                       class="mt-2 w-full rounded-obsidian-lg border border-outline-variant/40 bg-surface-container-low px-3 py-2 font-body-sm text-body-sm text-on-surface placeholder:text-outline focus:border-primary-container focus:outline-hidden">
            </div>

            <div>
                <label for="token" class="block font-label-sm text-label-sm uppercase tracking-[0.18em] text-outline">Código del pedido</label>
                <input id="token" name="token" type="text" required minlength="48" maxlength="48"
                       x-model="token" value="{{ old('token', $token) }}" placeholder="48 caracteres"
                       class="mt-2 w-full rounded-obsidian-lg border border-outline-variant/40 bg-surface-container-low px-3 py-2 font-body-sm text-body-sm text-on-surface placeholder:text-outline focus:border-primary-container focus:outline-hidden">
                @error('token')
                    <p class="mt-1.5 font-body-sm text-body-sm text-error" role="alert">{{ $message }}</p>
                @enderror
            </div>

            <div class="flex items-end">
                <button type="submit"
                        class="w-full rounded-obsidian-lg bg-primary-container px-4 py-2 font-body-md text-body-md font-medium text-on-primary-container transition hover:bg-primary-container/90 sm:w-auto">
                    Buscar pedido
                </button>
            </div>
        </form>
    </div>

    @if (session('success'))
        <div class="rounded-obsidian-lg border border-emerald-500/25 bg-emerald-500/10 px-4 py-3 font-body-sm text-body-sm text-emerald-300" role="status">
            {{ session('success') }}
        </div>
    @endif

    @if (session('error'))
        <div class="rounded-obsidian-lg border border-error/30 bg-error/10 px-4 py-3 font-body-sm text-body-sm text-error" role="alert">
            {{ session('error') }}
        </div>
    @endif

    @if ($venta)
        @php
            $numero = str_pad((string) $venta->id, 6, '0', STR_PAD_LEFT);
        @endphp

        <div class="overflow-hidden rounded-obsidian-xl border border-outline-variant/30 bg-surface-container-lowest/60 backdrop-blur-xl">
            <div class="flex flex-wrap items-center justify-between gap-3 border-b border-outline-variant/30 bg-surface-container-low px-5 py-4">
                <div>
                    <h2 class="font-headline-sm text-headline-sm text-on-surface">Pedido #{{ $numero }}</h2>
                    <p class="font-body-sm text-body-sm text-on-surface-variant">
                        {{ $venta->fecha?->format('d/m/Y H:i') }} · {{ $venta->detalles->sum('cantidad') }} unidad(es)
                    </p>
                </div>
                <span class="inline-flex items-center gap-1.5 rounded-obsidian border border-outline-variant/40 px-2 py-1 font-label-sm text-label-sm uppercase tracking-[0.14em] text-on-surface-variant">
                    <span class="h-1.5 w-1.5 rounded-full bg-current"></span>
                    {{ $venta->estado }}
                </span>
            </div>

            <table class="min-w-full text-body-md">
                <thead class="bg-surface-container-low">
                    <tr class="text-left">
                        <th class="px-4 py-3 font-label-sm text-label-sm uppercase tracking-[0.18em] text-outline">Producto</th>
                        <th class="px-4 py-3 text-right font-label-sm text-label-sm uppercase tracking-[0.18em] text-outline">Cantidad</th>
                        <th class="px-4 py-3 text-right font-label-sm text-label-sm uppercase tracking-[0.18em] text-outline">Subtotal</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($venta->detalles as $detalle)
                        <tr class="border-b border-outline-variant/15 last:border-0">
                            <td class="px-4 py-3.5 text-on-surface">{{ $detalle->producto?->nombre ?? 'Producto eliminado' }}</td>
                            <td class="px-4 py-3.5 text-right tabular-nums text-on-surface-variant">{{ $detalle->cantidad }}</td>
                            <td class="px-4 py-3.5 text-right tabular-nums text-on-surface">
                                {{ \App\Support\Dinero::formatear((float) $detalle->precio_unitario * $detalle->cantidad) }}
                            </td>
                        </tr>
                    @endforeach
                </tbody>
                <tfoot class="bg-surface-container-low">
                    <tr>
                        <th colspan="2" class="px-4 py-3.5 text-right font-label-sm text-label-sm uppercase tracking-[0.18em] text-outline">Total</th>
                        <th class="px-4 py-3.5 text-right font-label-md text-label-md tabular-nums text-on-surface">
                            {{ \App\Support\Dinero::formatear((float) $venta->total) }}
                        </th>
                    </tr>
                </tfoot>
            </table>
        </div>

        @if ($venta->comprobantes->isNotEmpty())
            <div class="rounded-obsidian-xl border border-outline-variant/30 bg-surface-container-lowest/60 p-5 backdrop-blur-xl">
                <h3 class="font-headline-sm text-headline-sm text-on-surface">Comprobantes enviados</h3>
                <ul class="mt-3 space-y-2">
                    @foreach ($venta->comprobantes as $comprobante)
                        <li class="flex flex-wrap items-center justify-between gap-2 font-body-sm text-body-sm">
                            <span class="text-on-surface">{{ $comprobante->nombre_original ?: 'Comprobante' }}</span>
                            <span class="text-on-surface-variant">{{ $comprobante->estado }}</span>
                        </li>
                        @if ($comprobante->motivo)
                            <li class="font-body-sm text-body-sm text-error">Motivo: {{ $comprobante->motivo }}</li>
                        @endif
                    @endforeach
                </ul>
            </div>
        @endif

        <div class="flex flex-wrap gap-3">
            @if ($venta->estado === 'Pendiente' && $venta->token_confirmacion)
                <a href="{{ route('pedido.pagar.form', ['venta' => $venta->id, 'token' => $venta->token_confirmacion]) }}"
                   class="inline-flex items-center rounded-obsidian-lg bg-primary-container px-4 py-2.5 font-body-md text-body-md font-medium text-on-primary-container transition hover:bg-primary-container/90">
                    Pagar mi pedido
                </a>

                <a href="{{ route('pedido.comprobante.form', ['venta' => $venta->id, 'token' => $venta->token_confirmacion]) }}"
                   class="inline-flex items-center rounded-obsidian-lg border border-outline-variant/40 px-4 py-2.5 font-body-md text-body-md font-medium text-on-surface-variant transition hover:border-primary-container/40 hover:text-on-surface">
                    Subir comprobante
                </a>

                <form method="POST" action="{{ route('pedido.mi.cancelar') }}"
                      onsubmit="return confirm('¿Cancelar el pedido #{{ $numero }}? Se libera el stock reservado.')">
                    @csrf
                    <input type="hidden" name="pedido" value="{{ $venta->id }}">
                    <input type="hidden" name="token" value="{{ $token }}">
                    <button type="submit"
                            class="inline-flex items-center rounded-obsidian-lg border border-error/50 px-4 py-2.5 font-body-md text-body-md font-medium text-error transition hover:bg-error/10">
                        Cancelar pedido
                    </button>
                </form>
            @endif
        </div>
    @elseif ($pedido !== '')
        <div class="rounded-obsidian-lg border border-error/30 bg-error/10 px-4 py-3 font-body-sm text-body-sm text-error" role="alert">
            No encontramos un pedido con ese número y código. Revisá el correo de confirmación.
        </div>
    @endif
</div>
@endsection
