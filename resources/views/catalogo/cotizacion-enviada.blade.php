@extends('layouts.public')

@section('robots', 'noindex, nofollow')

@section('title', 'Cotización '.$cotizacion->numero)

@push('head')
    {{-- Impresión: el cliente imprime la hoja sin el menú del sitio. --}}
    <style>
        @media print {
            body > header,
            body > footer {
                display: none !important;
            }

            body {
                background: #ffffff !important;
            }
        }
    </style>
@endpush

@section('content')
@php
    // El cliente lee su estado en palabras claras, no en el enum interno.
    $aprobada = $cotizacion->estaAprobada();
    $venta = $cotizacion->venta;

    // Etiqueta y mensaje salen del modelo: la hoja A4 dice lo mismo.
    $estadoCliente = $cotizacion->etiquetaEstadoCliente();

    $colorEstado = match ($cotizacion->estado) {
        'Aprobada', 'Convertida' => 'border-emerald-500/25 bg-emerald-500/10 text-emerald-400',
        'Vencida' => 'border-amber-500/25 bg-amber-500/10 text-amber-400',
        'Anulada' => 'border-error/25 bg-error/10 text-error',
        default => 'border-primary-container/25 bg-primary-container/10 text-secondary',
    };
@endphp

<div class="mx-auto max-w-3xl space-y-6">

    <header class="space-y-2 border-b border-outline-variant/30 pb-4">
        <p class="font-label-sm text-label-sm uppercase tracking-[0.18em] text-outline">Pixel Store</p>
        <h1 class="font-headline-lg text-headline-lg text-on-surface">
            {{ $aprobada ? 'Tu cotización fue aprobada' : 'Recibimos tu solicitud' }}
        </h1>
        <p class="font-body-sm text-body-sm text-on-surface-variant">
            @if ($aprobada)
                Esta hoja es tu cotización aprobada. Podés descargarla, imprimirla o consultarla cuando quieras.
            @else
                Guardá este enlace: es tu cotización. La vemos también en el panel y un
                asesor te contacta para confirmar precio, stock y entrega.
            @endif
        </p>
    </header>

    <div class="rounded-obsidian-xl border border-outline-variant/30 bg-surface-container-lowest/60 p-6 backdrop-blur-xl">
        <div class="flex flex-wrap items-start justify-between gap-4">
            <div>
                <p class="font-label-sm text-label-sm uppercase tracking-[0.18em] text-outline">Cotización</p>
                <p class="mt-1 font-headline-md text-headline-md tabular-nums text-on-surface">{{ $cotizacion->numero }}</p>
            </div>

            <span class="inline-flex items-center gap-1.5 rounded-obsidian border px-2 py-1 font-label-sm text-label-sm uppercase tracking-[0.14em] {{ $colorEstado }}">
                <span class="h-1.5 w-1.5 rounded-full bg-current"></span>
                {{ $estadoCliente }}
            </span>
        </div>

        <p class="mt-4 font-body-sm text-body-sm text-on-surface-variant" role="status">
            {{ $cotizacion->mensajeCliente() }}
        </p>

        <dl class="mt-6 grid grid-cols-1 gap-4 sm:grid-cols-2">
            <div>
                <dt class="font-label-sm text-label-sm uppercase tracking-[0.18em] text-outline">Cliente</dt>
                <dd class="mt-1 font-body-sm text-body-sm text-on-surface">{{ $cotizacion->nombre_cliente }}</dd>
            </div>
            <div>
                <dt class="font-label-sm text-label-sm uppercase tracking-[0.18em] text-outline">Emitida</dt>
                <dd class="mt-1 font-body-sm text-body-sm text-on-surface">{{ $cotizacion->fecha_emision->format('d/m/Y') }}</dd>
            </div>
            <div>
                <dt class="font-label-sm text-label-sm uppercase tracking-[0.18em] text-outline">Válida hasta</dt>
                <dd class="mt-1 font-body-sm text-body-sm text-on-surface">{{ $cotizacion->fecha_vencimiento->format('d/m/Y') }}</dd>
            </div>
            <div>
                <dt class="font-label-sm text-label-sm uppercase tracking-[0.18em] text-outline">Contacto</dt>
                <dd class="mt-1 font-body-sm text-body-sm text-on-surface">
                    {{ $cotizacion->telefono }}
                    @if ($cotizacion->email)
                        <span class="block text-on-surface-variant">{{ $cotizacion->email }}</span>
                    @endif
                </dd>
            </div>
        </dl>
    </div>

    <div class="overflow-hidden rounded-obsidian-xl border border-outline-variant/30 bg-surface-container-lowest/60 backdrop-blur-xl">
        <table class="min-w-full text-body-sm">
            <thead class="bg-surface-container-low">
                <tr class="text-left">
                    <th class="px-4 py-3 font-label-sm text-label-sm uppercase tracking-[0.18em] text-outline">Producto</th>
                    <th class="px-4 py-3 text-right font-label-sm text-label-sm uppercase tracking-[0.18em] text-outline">Cant.</th>
                    <th class="px-4 py-3 text-right font-label-sm text-label-sm uppercase tracking-[0.18em] text-outline">P. unitario</th>
                    <th class="px-4 py-3 text-right font-label-sm text-label-sm uppercase tracking-[0.18em] text-outline">Subtotal</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($cotizacion->items as $item)
                    <tr class="border-b border-outline-variant/15 last:border-0">
                        <td class="px-4 py-3 text-on-surface">
                            @if ($item->producto)
                                <a href="{{ route('catalogo.producto', $item->producto->slug) }}"
                                   class="transition hover:text-secondary">{{ $item->nombre }}</a>
                            @else
                                {{ $item->nombre }}
                            @endif
                        </td>
                        <td class="px-4 py-3 text-right tabular-nums text-on-surface-variant">{{ $item->cantidad }}</td>
                        <td class="px-4 py-3 text-right tabular-nums text-on-surface-variant">{{ \App\Support\Dinero::formatear((float) $item->precio_unitario) }}</td>
                        <td class="px-4 py-3 text-right tabular-nums text-on-surface">{{ \App\Support\Dinero::formatear($item->subtotal()) }}</td>
                    </tr>
                @endforeach
            </tbody>
            <tfoot>
                @if ((float) $cotizacion->descuento > 0)
                    <tr class="bg-surface-container-low">
                        <td colspan="3" class="px-4 py-3 text-right font-label-md text-label-md uppercase tracking-[0.14em] text-outline">Subtotal</td>
                        <td class="px-4 py-3 text-right tabular-nums text-on-surface">{{ \App\Support\Dinero::formatear((float) $cotizacion->subtotal) }}</td>
                    </tr>
                    <tr class="bg-surface-container-low">
                        <td colspan="3" class="px-4 py-3 text-right font-label-md text-label-md uppercase tracking-[0.14em] text-outline">Descuento</td>
                        <td class="px-4 py-3 text-right tabular-nums text-emerald-400">- {{ \App\Support\Dinero::formatear((float) $cotizacion->descuento) }}</td>
                    </tr>
                @endif
                <tr class="bg-surface-container-low">
                    <td colspan="3" class="px-4 py-3.5 text-right font-label-md text-label-md uppercase tracking-[0.14em] text-outline">Total</td>
                    <td class="px-4 py-3.5 text-right font-headline-sm text-headline-sm tabular-nums text-on-surface">{{ \App\Support\Dinero::formatear($cotizacion->total) }}</td>
                </tr>
            </tfoot>
        </table>
    </div>

    @if ($cotizacion->notas)
        <div class="rounded-obsidian-xl border border-outline-variant/30 bg-surface-container-lowest/60 p-5 backdrop-blur-xl">
            <p class="font-label-sm text-label-sm uppercase tracking-[0.18em] text-outline">Tus comentarios</p>
            <p class="mt-2 whitespace-pre-line font-body-sm text-body-sm text-on-surface-variant">{{ $cotizacion->notas }}</p>
        </div>
    @endif

    <div class="flex flex-wrap items-center gap-3 print:hidden">
        {{-- El PDF es el documento formal: solo existe con la cotización aprobada. --}}
        @if ($cotizacion->puedeDescargarPdf())
            <a href="{{ route('cotizacion.pdf', ['cotizacion' => $cotizacion->id, 'token' => $token]) }}"
               class="inline-flex items-center gap-2 rounded-obsidian-lg bg-primary-container px-4 py-2 font-label-sm text-label-sm uppercase tracking-[0.18em] text-on-primary-container transition hover:bg-primary-container/90">
                Descargar PDF
            </a>
        @endif

        {{-- Hoja A4 limpia: fondo blanco y sin menú del sitio. Misma regla que el
             PDF: recién se abre cuando ventas aprobó la cotización. --}}
        @if ($cotizacion->puedeDescargarPdf())
            <a href="{{ route('cotizacion.imprimir', ['cotizacion' => $cotizacion->id, 'token' => $token]) }}"
               target="_blank" rel="noopener"
               class="inline-flex items-center rounded-obsidian-lg border border-outline-variant/40 px-4 py-2 font-label-sm text-label-sm uppercase tracking-[0.18em] text-on-surface-variant transition hover:border-primary-container/40 hover:text-on-surface">
                Imprimir
            </a>
        @endif

        @if ($venta && $venta->token_confirmacion)
            @if ($venta->estado === 'Pagado')
                <span class="inline-flex items-center rounded-obsidian-lg border border-emerald-500/25 bg-emerald-500/10 px-4 py-2 font-label-sm text-label-sm uppercase tracking-[0.18em] text-emerald-400">
                    Pago confirmado
                </span>
            @elseif ($venta->estado === 'Pendiente')
                <a href="{{ route('pedido.pagar.form', ['venta' => $venta->id, 'token' => $venta->token_confirmacion]) }}"
                   class="inline-flex items-center rounded-obsidian-lg border border-emerald-500/30 px-4 py-2 font-label-sm text-label-sm uppercase tracking-[0.18em] text-emerald-400 transition hover:bg-emerald-500/10">
                    Pagar ahora
                </a>
            @endif
        @endif

        <a href="{{ route('catalogo.index') }}"
           class="inline-flex items-center rounded-obsidian-lg border border-outline-variant/40 px-4 py-2 font-label-sm text-label-sm uppercase tracking-[0.18em] text-on-surface-variant transition hover:border-primary-container/40 hover:text-on-surface">
            Volver al catálogo
        </a>
        <a href="mailto:ventas@pixelstore.com?subject={{ rawurlencode('Cotización '.$cotizacion->numero) }}"
           class="inline-flex items-center rounded-obsidian-lg border border-outline-variant/40 px-4 py-2 font-label-sm text-label-sm uppercase tracking-[0.18em] text-on-surface-variant transition hover:border-primary-container/40 hover:text-on-surface">
            Escribir a ventas
        </a>
    </div>

    <p class="font-label-sm text-label-sm leading-relaxed text-outline">
        @if ($aprobada)
            Los precios y el descuento de esta hoja están confirmados por Pixel Store.
        @else
            Los precios son referenciales hasta que un asesor confirme la cotización.
            Cuando la apruebe, vas a poder descargar el PDF desde esta misma página.
        @endif
        Tus datos se usan solo para responderte; ver
        <a href="{{ route('legal.privacidad') }}" class="text-secondary underline-offset-2 hover:underline">política de privacidad</a>.
    </p>
</div>
@endsection
