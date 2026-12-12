@extends('layouts.app')

@section('title', 'Pedido web')
@section('subtitle', 'Ventas del catálogo público')

@section('content')
@php
    $numero = '#'.str_pad((string) $venta->id, 6, '0', STR_PAD_LEFT);

    // Badge por estado: mismo color para el pedido, el pago y el comprobante.
    $claseBadge = static fn (?string $estado): string => match ($estado) {
        'Pagado', 'Completado', 'Aprobado' => 'border-emerald-500/25 bg-emerald-500/10 text-emerald-400',
        'Pendiente' => 'border-amber-500/25 bg-amber-500/10 text-amber-400',
        'Rechazado' => 'border-error/50 bg-error/10 text-error',
        default => 'border-outline-variant/30 bg-surface-container-low text-outline',
    };

    $claseEstado = $claseBadge($venta->estado);

    // T02: pago que pasó por la pasarela, con su estado externo.
    $pagoExterno = $venta->pagos->whereNotNull('proveedor')->sortByDesc('id')->first();
    $clasePago = $claseBadge($pagoExterno?->estado);
    $pagoSinWebhook = $pagoExterno && $pagoExterno->estado_externo === 'completed'
        && $pagoExterno->estado !== 'Completado';

    // HU-S3-07: campaña de la primera visita que trajo al comprador.
    $utmPedido = array_filter([
        'Origen' => $venta->utm_source,
        'Medio' => $venta->utm_medium,
        'Campaña' => $venta->utm_campaign,
        'Término' => $venta->utm_term,
        'Contenido' => $venta->utm_content,
    ], static fn (?string $valor): bool => filled($valor));
@endphp

<div class="space-y-6" x-data="{ cancelarAbierto: false, motivoAbierto: {{ $errors->has('motivo') && old('comprobante_id') ? (int) old('comprobante_id') : 'null' }} }">

    <div class="flex flex-wrap items-start justify-between gap-4">
        <div>
            <p class="font-label-sm text-label-sm uppercase tracking-[0.18em] text-outline">Pedido web</p>
            <h2 class="mt-1 font-headline-md text-headline-md text-on-surface">{{ $numero }}</h2>
            <p class="mt-1 font-body-sm text-body-sm text-on-surface-variant">
                {{ $venta->fecha?->format('d/m/Y H:i') }} · origen web
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-3">
            <span class="inline-flex items-center gap-1.5 rounded-obsidian border px-2 py-1 font-label-sm text-label-sm uppercase tracking-[0.14em] {{ $claseEstado }}">
                <span class="h-1.5 w-1.5 rounded-full bg-current"></span>
                {{ $venta->estado }}
            </span>

            @if ($venta->estado === 'Pendiente')
                @can('confirmar pedidos')
                    <form method="POST" action="{{ route('admin.pedidos-web.pagar', $venta) }}"
                          onsubmit="return confirm('¿Marcar el pedido {{ $numero }} como pagado? Se registrará el ingreso.')">
                        @csrf
                        <button type="submit"
                                class="rounded-obsidian-lg bg-primary-container px-4 py-2 text-body-md font-medium text-on-primary-container transition hover:bg-primary-container/90">
                            Marcar como pagado
                        </button>
                    </form>
                @endcan

                @can('cancelar pedidos')
                    <button type="button" x-on:click="cancelarAbierto = true"
                            class="rounded-obsidian-lg border border-error/50 px-4 py-2 text-body-md font-medium text-error transition hover:bg-error/10">
                        Cancelar pedido
                    </button>
                @endcan
            @endif

            <a href="{{ route('admin.pedidos-web.index') }}"
               class="text-body-sm text-on-surface-variant transition hover:text-on-surface">
                Volver al listado
            </a>
        </div>
    </div>

    <div class="grid grid-cols-1 gap-6 lg:grid-cols-[1fr_320px]">

        {{-- Líneas --}}
        <div class="overflow-hidden rounded-obsidian-xl border border-outline-variant/30 bg-surface-container-lowest/60 backdrop-blur-xl">
            <div class="border-b border-outline-variant/30 bg-surface-container-low px-5 py-4">
                <h3 class="font-headline-sm text-headline-sm text-on-surface">Productos</h3>
            </div>

            <table class="min-w-full text-body-md">
                <thead class="bg-surface-container-low">
                    <tr class="text-left">
                        <th class="px-4 py-3 font-label-sm text-label-sm uppercase tracking-[0.18em] text-outline">Producto</th>
                        <th class="px-4 py-3 text-right font-label-sm text-label-sm uppercase tracking-[0.18em] text-outline">Cantidad</th>
                        <th class="px-4 py-3 text-right font-label-sm text-label-sm uppercase tracking-[0.18em] text-outline">Precio</th>
                        <th class="px-4 py-3 text-right font-label-sm text-label-sm uppercase tracking-[0.18em] text-outline">Subtotal</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($venta->detalles as $detalle)
                        <tr class="border-b border-outline-variant/15 last:border-0">
                            <td class="px-4 py-3.5 text-on-surface">{{ $detalle->producto?->nombre ?? 'Producto eliminado' }}</td>
                            <td class="px-4 py-3.5 text-right tabular-nums text-on-surface-variant">{{ $detalle->cantidad }}</td>
                            <td class="px-4 py-3.5 text-right tabular-nums text-on-surface-variant">
                                {{ \App\Support\Dinero::formatear((float) $detalle->precio_unitario) }}
                            </td>
                            <td class="px-4 py-3.5 text-right tabular-nums text-on-surface">
                                {{ \App\Support\Dinero::formatear((float) $detalle->precio_unitario * $detalle->cantidad) }}
                            </td>
                        </tr>
                    @endforeach
                </tbody>
                <tfoot class="bg-surface-container-low">
                    @if ((float) $venta->descuento_cupon > 0)
                        <tr>
                            <th colspan="3" class="px-4 py-2 text-right font-label-sm text-label-sm uppercase tracking-[0.18em] text-outline">
                                Descuento{{ $venta->cupon ? ' ('.$venta->cupon->codigo.')' : '' }}
                            </th>
                            <th class="px-4 py-2 text-right tabular-nums text-emerald-400">
                                − {{ \App\Support\Dinero::formatear((float) $venta->descuento_cupon) }}
                            </th>
                        </tr>
                    @endif
                    @if ((float) $venta->costo_envio > 0)
                        <tr>
                            <th colspan="3" class="px-4 py-2 text-right font-label-sm text-label-sm uppercase tracking-[0.18em] text-outline">Envío (delivery)</th>
                            <th class="px-4 py-2 text-right tabular-nums text-on-surface-variant">
                                {{ \App\Support\Dinero::formatear((float) $venta->costo_envio) }}
                            </th>
                        </tr>
                    @endif
                    <tr>
                        <th colspan="3" class="px-4 py-3.5 text-right font-label-sm text-label-sm uppercase tracking-[0.18em] text-outline">Total</th>
                        <th class="px-4 py-3.5 text-right font-label-md text-label-md tabular-nums text-on-surface">
                            {{ \App\Support\Dinero::formatear((float) $venta->total) }}
                        </th>
                    </tr>
                </tfoot>
            </table>
        </div>

        {{-- Contacto --}}
        <aside class="self-start space-y-4 rounded-obsidian-xl border border-outline-variant/30 bg-surface-container-lowest/60 p-5 backdrop-blur-xl">
            <div>
                <p class="font-label-sm text-label-sm uppercase tracking-[0.18em] text-outline">Contacto</p>
                <p class="mt-1.5 font-body-md text-body-md text-on-surface">{{ $venta->cliente?->nombre ?? 'Sin cliente' }}</p>
                <p class="font-body-sm text-body-sm text-on-surface-variant">NIT/CI {{ $venta->cliente?->nit_ci ?? '—' }}</p>
            </div>

            <div class="space-y-1.5 border-t border-outline-variant/20 pt-4">
                <p class="font-label-sm text-label-sm uppercase tracking-[0.18em] text-outline">Email</p>
                @if ($venta->cliente?->email)
                    <a href="mailto:{{ $venta->cliente->email }}" class="font-body-sm text-body-sm text-secondary transition hover:text-on-surface">
                        {{ $venta->cliente->email }}
                    </a>
                @else
                    <p class="font-body-sm text-body-sm text-outline">—</p>
                @endif
            </div>

            <div class="space-y-1.5 border-t border-outline-variant/20 pt-4">
                <p class="font-label-sm text-label-sm uppercase tracking-[0.18em] text-outline">Teléfono</p>
                @if ($venta->cliente?->telefono)
                    <a href="tel:{{ $venta->cliente->telefono }}" class="font-body-sm text-body-sm text-secondary transition hover:text-on-surface">
                        {{ $venta->cliente->telefono }}
                    </a>
                @else
                    <p class="font-body-sm text-body-sm text-outline">—</p>
                @endif
            </div>

            <div class="space-y-1.5 border-t border-outline-variant/20 pt-4">
                <p class="font-label-sm text-label-sm uppercase tracking-[0.18em] text-outline">Dirección de entrega</p>
                <p class="font-body-sm text-body-sm text-on-surface-variant">{{ $venta->cliente?->direccion ?? '—' }}</p>
            </div>

            <div class="space-y-1.5 border-t border-outline-variant/20 pt-4">
                <p class="font-label-sm text-label-sm uppercase tracking-[0.18em] text-outline">Atribución</p>
                @forelse ($utmPedido as $etiqueta => $valor)
                    <div class="flex items-start justify-between gap-3">
                        <span class="font-label-sm text-label-sm uppercase tracking-[0.14em] text-outline">{{ $etiqueta }}</span>
                        <span class="break-all text-right font-label-md text-label-md text-on-surface-variant">{{ $valor }}</span>
                    </div>
                @empty
                    <p class="font-body-sm text-body-sm text-outline">Sin campaña registrada</p>
                @endforelse
            </div>
        </aside>
    </div>

    {{-- Cobro en línea (T02): proveedor, referencia y estado externo para conciliar --}}
    @if ($pagoExterno)
        <div class="rounded-obsidian-xl border border-outline-variant/30 bg-surface-container-lowest/60 p-5 backdrop-blur-xl">
            <div class="flex flex-wrap items-start justify-between gap-3">
                <div>
                    <p class="font-label-sm text-label-sm uppercase tracking-[0.18em] text-outline">Cobro en línea</p>
                    <h3 class="mt-1 font-headline-sm text-headline-sm text-on-surface">Pasarela de pago</h3>
                </div>

                <span class="inline-flex items-center gap-1.5 rounded-obsidian border px-2 py-1 font-label-sm text-label-sm uppercase tracking-[0.14em] {{ $clasePago }}">
                    <span class="h-1.5 w-1.5 rounded-full bg-current"></span>
                    Pago {{ $pagoExterno->estado }}
                </span>
            </div>

            <div class="mt-4 grid grid-cols-1 gap-4 border-t border-outline-variant/15 pt-4 sm:grid-cols-3">
                <div>
                    <p class="font-label-sm text-label-sm uppercase tracking-[0.18em] text-outline">Proveedor</p>
                    <p class="mt-1 font-label-md text-label-md text-on-surface">{{ $pagoExterno->proveedor }}</p>
                </div>

                <div>
                    <p class="font-label-sm text-label-sm uppercase tracking-[0.18em] text-outline">Referencia externa</p>
                    <p class="mt-1 break-all font-label-md text-label-md text-on-surface-variant">{{ $pagoExterno->referencia ?? '—' }}</p>
                </div>

                <div>
                    <p class="font-label-sm text-label-sm uppercase tracking-[0.18em] text-outline">Estado en el proveedor</p>
                    <p class="mt-1 font-label-md text-label-md text-on-surface-variant">{{ $pagoExterno->estado_externo ?? 'Sin consultar' }}</p>
                </div>
            </div>

            @if ($pagoSinWebhook)
                <div class="mt-4 rounded-obsidian-lg border border-amber-500/25 bg-amber-500/10 px-4 py-3">
                    <p class="font-label-sm text-label-sm uppercase tracking-[0.18em] text-amber-400">Banco confirmó, webhook pendiente</p>
                    <p class="mt-1 font-body-sm text-body-sm text-on-surface-variant">
                        El proveedor informó el pago como <span class="text-on-surface">completed</span> pero no llegó el
                        webhook firmado. Verificá el cobro y, si corresponde, usá «Marcar como pagado» para acreditarlo.
                    </p>
                </div>
            @endif
        </div>
    @endif

    {{-- Comprobante de transferencia (T06/T42) --}}
    <div class="rounded-obsidian-xl border border-outline-variant/30 bg-surface-container-lowest/60 p-5 backdrop-blur-xl">
        <div class="flex flex-wrap items-start justify-between gap-3">
            <div>
                <p class="font-label-sm text-label-sm uppercase tracking-[0.18em] text-outline">Comprobante</p>
                <h3 class="mt-1 font-headline-sm text-headline-sm text-on-surface">Transferencia del comprador</h3>
            </div>

            @php
                $ultimoComprobante = $venta->comprobantes->first();
                $claseComprobante = $claseBadge($ultimoComprobante?->estado);
            @endphp

            <span class="inline-flex items-center gap-1.5 rounded-obsidian border px-2 py-1 font-label-sm text-label-sm uppercase tracking-[0.14em] {{ $claseComprobante }}">
                <span class="h-1.5 w-1.5 rounded-full bg-current"></span>
                {{ $ultimoComprobante?->estado ?? 'Sin comprobante' }}
            </span>
        </div>

        @forelse ($venta->comprobantes as $comprobante)
            <div class="mt-4 flex flex-wrap items-center justify-between gap-3 border-t border-outline-variant/15 pt-3">
                <div>
                    <p class="font-body-md text-body-md text-on-surface">
                        {{ $comprobante->nombre_original ?? 'Comprobante' }}
                    </p>
                    <p class="font-body-sm text-body-sm text-on-surface-variant">
                        {{ $comprobante->created_at?->format('d/m/Y H:i') }} · {{ $comprobante->estado }}
                        @if ($comprobante->motivo)
                            · {{ $comprobante->motivo }}
                        @endif
                    </p>
                </div>

                <div class="flex flex-wrap items-center gap-3">
                    <a href="{{ route('admin.pedidos-web.comprobante', [$venta, $comprobante]) }}"
                       class="text-body-sm text-secondary transition hover:text-on-surface">
                        Ver archivo
                    </a>

                    @if ($comprobante->estaPendiente() && $venta->estado === 'Pendiente')
                        @can('confirmar pedidos')
                            <form method="POST"
                                  action="{{ route('admin.pedidos-web.comprobante.aprobar', [$venta, $comprobante]) }}"
                                  onsubmit="return confirm('¿Aprobar el comprobante y marcar el pedido {{ $numero }} como pagado?')">
                                @csrf
                                <button type="submit"
                                        class="rounded-obsidian border border-emerald-500/40 px-3 py-1.5 font-label-md text-label-md uppercase tracking-[0.14em] text-emerald-400 transition hover:bg-emerald-500/10">
                                    Aprobar
                                </button>
                            </form>

                            <button type="button" x-on:click="motivoAbierto = {{ $comprobante->id }}"
                                    class="rounded-obsidian border border-error/40 px-3 py-1.5 font-label-md text-label-md uppercase tracking-[0.14em] text-error transition hover:bg-error/10">
                                Rechazar
                            </button>
                        @endcan
                    @endif
                </div>
            </div>
        @empty
            <p class="mt-4 border-t border-outline-variant/15 pt-3 font-body-sm text-body-sm text-on-surface-variant">
                El comprador todavía no subió ningún comprobante.
            </p>
        @endforelse
    </div>

    {{-- Modales de rechazo del comprobante (T08) --}}
    @foreach ($venta->comprobantes as $comprobante)
        @if ($comprobante->estaPendiente() && $venta->estado === 'Pendiente')
            @can('confirmar pedidos')
                <div x-cloak x-show="motivoAbierto === {{ $comprobante->id }}"
                     x-on:keydown.escape.window="motivoAbierto = null"
                     class="fixed inset-0 z-50" role="dialog" aria-modal="true"
                     aria-labelledby="rechazo-titulo-{{ $comprobante->id }}">
                    <div class="absolute inset-0 bg-black/70 backdrop-blur-sm" x-on:click="motivoAbierto = null"></div>

                    <div class="absolute left-1/2 top-1/2 w-[calc(100%-2rem)] max-w-md -translate-x-1/2 -translate-y-1/2 rounded-obsidian-xl border border-outline-variant/40 bg-surface-container-high p-6 shadow-2xl">
                        <h3 id="rechazo-titulo-{{ $comprobante->id }}" class="font-headline-sm text-headline-sm text-on-surface">
                            Rechazar comprobante
                        </h3>

                        <p class="mt-2 font-body-sm text-body-sm text-on-surface-variant">
                            El pedido {{ $numero }} sigue en <span class="text-on-surface">Pendiente</span> y el comprador
                            puede subir otro. El motivo se guarda en la auditoría.
                        </p>

                        <form method="POST"
                              action="{{ route('admin.pedidos-web.comprobante.rechazar', [$venta, $comprobante]) }}"
                              class="mt-4 space-y-3">
                            @csrf
                            <input type="hidden" name="comprobante_id" value="{{ $comprobante->id }}">

                            <div>
                                <label for="motivo-{{ $comprobante->id }}"
                                       class="block font-label-sm text-label-sm uppercase tracking-[0.18em] text-outline">
                                    Motivo del rechazo
                                </label>
                                <textarea id="motivo-{{ $comprobante->id }}" name="motivo" rows="3" required maxlength="255"
                                          placeholder="Por ejemplo: el monto no coincide con el total del pedido."
                                          class="mt-2 w-full rounded-obsidian-lg border border-outline-variant/40 bg-surface-container-low px-3 py-2 font-body-sm text-body-sm text-on-surface placeholder:text-outline focus:border-primary-container focus:outline-hidden focus-visible:ring-2 focus-visible:ring-primary-container/60">{{ old('comprobante_id') == $comprobante->id ? old('motivo') : '' }}</textarea>

                                @if ($errors->has('motivo') && old('comprobante_id') == $comprobante->id)
                                    <p class="mt-1.5 font-body-sm text-body-sm text-error" role="alert">{{ $errors->first('motivo') }}</p>
                                @endif
                            </div>

                            <div class="flex justify-end gap-3 pt-1">
                                <button type="button" x-on:click="motivoAbierto = null"
                                        class="rounded-obsidian-lg border border-outline-variant/40 px-4 py-2 text-body-md text-on-surface-variant transition hover:text-on-surface">
                                    Volver
                                </button>

                                <button type="submit"
                                        class="rounded-obsidian-lg bg-error/90 px-4 py-2 text-body-md font-medium text-white transition hover:bg-error">
                                    Rechazar comprobante
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            @endcan
        @endif
    @endforeach

    {{-- Modal de cancelación --}}
    @can('cancelar pedidos')
    <div x-cloak x-show="cancelarAbierto" x-on:keydown.escape.window="cancelarAbierto = false"
         class="fixed inset-0 z-50" role="dialog" aria-modal="true" aria-labelledby="cancelar-titulo">
        <div class="absolute inset-0 bg-black/70 backdrop-blur-sm" x-on:click="cancelarAbierto = false"></div>

        <div class="absolute left-1/2 top-1/2 w-[calc(100%-2rem)] max-w-md -translate-x-1/2 -translate-y-1/2 rounded-obsidian-xl border border-outline-variant/40 bg-surface-container-high p-6 shadow-2xl">
            <h3 id="cancelar-titulo" class="font-headline-sm text-headline-sm text-on-surface">
                Cancelar pedido {{ $numero }}
            </h3>

            <p class="mt-2 font-body-sm text-body-sm text-on-surface-variant">
                El pedido pasará a <span class="text-on-surface">Cancelada</span> y se reingresará el stock reservado.
                Esta acción no se puede deshacer.
            </p>

            <form method="POST" action="{{ route('admin.pedidos-web.cancelar', $venta) }}" class="mt-5 flex justify-end gap-3">
                @csrf

                <button type="button" x-on:click="cancelarAbierto = false"
                        class="rounded-obsidian-lg border border-outline-variant/40 px-4 py-2 text-body-md text-on-surface-variant transition hover:text-on-surface">
                    Volver
                </button>

                <button type="submit"
                        class="rounded-obsidian-lg bg-error/90 px-4 py-2 text-body-md font-medium text-white transition hover:bg-error">
                    Cancelar pedido
                </button>
            </form>
        </div>
    </div>
    @endcan
</div>
@endsection
