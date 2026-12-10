@extends('layouts.app')

@section('title', $cotizacion->numero)
@section('subtitle', 'Detalle de la cotización')

@section('content')
<div class="max-w-4xl space-y-6">

    <div class="flex items-center justify-between">
        <div>
            <p class="font-label-sm text-label-sm uppercase tracking-[0.18em] text-outline">Cotización</p>
            <h1 class="mt-1 font-headline-md text-headline-md text-on-surface">{{ $cotizacion->numero }}</h1>
        </div>
        <div class="flex items-center gap-2">
            <a href="{{ route('admin.cotizaciones.pdf', $cotizacion) }}"
               class="rounded-obsidian-lg bg-surface-container px-4 py-2 font-body-md text-body-md text-on-surface-variant transition hover:text-on-surface">PDF</a>
            @can('convertir', $cotizacion)
                <form method="POST" action="{{ route('admin.cotizaciones.convertir', $cotizacion) }}" class="inline">
                    @csrf
                    <button type="submit" class="rounded-obsidian-lg bg-primary-container px-4 py-2 font-body-md text-body-md text-on-primary-container transition hover:bg-primary-container/90">Convertir a venta</button>
                </form>
            @endcan
            @can('anular', $cotizacion)
                <form method="POST" action="{{ route('admin.cotizaciones.anular', $cotizacion) }}" class="inline">
                    @csrf
                    <button type="submit" onclick="return confirm('¿Anular esta cotización?')"
                            class="rounded-obsidian-lg bg-error/10 px-4 py-2 font-body-md text-body-md text-error transition hover:bg-error/20">Anular</button>
                </form>
            @endcan
        </div>
    </div>

    {{-- Aprobación: fija el descuento y habilita el pago del cliente. --}}
    @can('aprobar', $cotizacion)
        <div class="rounded-obsidian-xl border border-outline-variant/30 bg-surface-container-lowest/60 p-5 backdrop-blur-xl">
            <form method="POST" action="{{ route('admin.cotizaciones.aprobar', $cotizacion) }}" class="flex flex-wrap items-end gap-3">
                @csrf
                <div class="min-w-[220px] flex-1">
                    <label for="descuento" class="mb-1 block font-label-sm text-label-sm uppercase tracking-[0.18em] text-outline">
                        Descuento en Bs (máximo {{ \App\Support\Dinero::formatear((float) $cotizacion->subtotal) }})
                    </label>
                    <input type="number" name="descuento" id="descuento" step="0.01" min="0"
                           max="{{ (float) $cotizacion->subtotal }}"
                           value="{{ old('descuento', (float) $cotizacion->descuento) }}"
                           class="w-full rounded-obsidian border-outline-variant/40 bg-surface-container-low px-3 py-2 font-body-md text-body-md text-on-surface tabular-nums">
                    @error('descuento')
                        <p class="mt-1 font-body-sm text-body-sm text-error">{{ $message }}</p>
                    @enderror
                </div>
                <button type="submit"
                        class="rounded-obsidian bg-primary-container px-4 py-2 font-label-md text-label-md uppercase tracking-[0.14em] text-white transition hover:bg-primary-container/85">
                    Aprobar y habilitar pago
                </button>
            </form>
            <p class="mt-2 font-body-sm text-body-sm text-outline">
                Al aprobar, el cliente ve el descuento en su hoja y puede pasar a pagar.
            </p>
        </div>
    @endcan

    {{-- HU-2.1b: envío por correo y compartir por WhatsApp --}}
    @can('ver cotizaciones')
        @php
            $telefono = preg_replace('/\D/', '', (string) $cotizacion->telefono);
            $enlacePublico = $cotizacion->enlacePublico();
            $textoWhatsapp = rawurlencode(
                "Cotización {$cotizacion->numero} de Pixel Store para {$cotizacion->nombre_cliente}. "
                ."Total: Bs ".number_format((float) $cotizacion->total, 2, ',', '.')."."
                .($enlacePublico ? "\n\nVer la cotización en línea: ".$enlacePublico : '')
            );
            $urlWhatsapp = 'https://wa.me/'.($telefono !== '' ? '591'.$telefono : '').'?text='.$textoWhatsapp;
        @endphp

        <div class="rounded-obsidian-xl border border-outline-variant/30 bg-surface-container-lowest/60 p-5 backdrop-blur-xl">
            <form method="POST" action="{{ route('admin.cotizaciones.enviar', $cotizacion) }}" class="flex flex-wrap items-end gap-3">
                @csrf
                <div class="min-w-[240px] flex-1">
                    <label for="email" class="mb-1 block font-label-sm text-label-sm uppercase tracking-[0.18em] text-outline">Enviar por correo</label>
                    <input type="email" name="email" id="email" value="{{ old('email', $cotizacion->email) }}"
                           placeholder="cliente@correo.com"
                           class="w-full rounded-obsidian border-outline-variant/40 bg-surface-container-low px-3 py-2 font-body-md text-body-md text-on-surface">
                    @error('email')
                        <p class="mt-1 font-body-sm text-body-sm text-error">{{ $message }}</p>
                    @enderror
                </div>
                <button type="submit"
                        class="rounded-obsidian bg-primary-container px-4 py-2 font-label-md text-label-md uppercase tracking-[0.14em] text-white transition hover:bg-primary-container/85">
                    Enviar
                </button>
                <a href="{{ $urlWhatsapp }}" target="_blank" rel="noopener"
                   class="rounded-obsidian border border-emerald-500/30 px-4 py-2 font-label-md text-label-md uppercase tracking-[0.14em] text-emerald-400 transition hover:bg-emerald-500/10">
                    WhatsApp
                </a>
            </form>

            {{-- Enlace público con token: el cliente vuelve a ver su cotización. --}}
            @if ($enlacePublico)
                <div class="mt-4 border-t border-outline-variant/20 pt-4"
                     x-data="{
                         copiado: false,
                         copiar() {
                             const marcar = () => {
                                 this.copiado = true;
                                 setTimeout(() => this.copiado = false, 2000);
                             };
                             if (navigator.clipboard && window.isSecureContext) {
                                 navigator.clipboard.writeText(this.$refs.enlace.value).then(marcar).catch(() => {
                                     this.$refs.enlace.select();
                                     document.execCommand('copy');
                                     marcar();
                                 });
                             } else {
                                 this.$refs.enlace.select();
                                 document.execCommand('copy');
                                 marcar();
                             }
                         }
                     }">
                    <label for="enlace-publico" class="mb-1 block font-label-sm text-label-sm uppercase tracking-[0.18em] text-outline">Enlace público del cliente</label>
                    <div class="flex flex-wrap items-center gap-2">
                        <input type="text" id="enlace-publico" x-ref="enlace" readonly
                               value="{{ $enlacePublico }}"
                               x-on:focus="$event.target.select()"
                               class="min-w-[240px] flex-1 rounded-obsidian border border-outline-variant/40 bg-surface-container-low px-3 py-2 font-body-sm text-body-sm text-on-surface-variant">
                        <button type="button" x-on:click="copiar()"
                                class="rounded-obsidian border border-outline-variant/40 px-4 py-2 font-label-sm text-label-sm uppercase tracking-[0.14em] text-on-surface-variant transition hover:border-primary-container/40 hover:text-on-surface">
                            <span x-show="! copiado">Copiar</span>
                            <span x-show="copiado" x-cloak class="text-emerald-400">Copiado</span>
                        </button>
                    </div>
                    <p class="mt-1 font-body-sm text-body-sm text-outline">
                        El cliente abre este enlace sin cuenta. Se envía también en el correo de la cotización.
                    </p>
                </div>
            @else
                <p class="mt-4 border-t border-outline-variant/20 pt-4 font-body-sm text-body-sm text-outline">
                    El enlace público se crea cuando enviás la cotización por correo.
                </p>
            @endif
        </div>
    @endcan

    <div class="rounded-obsidian-xl border border-outline-variant/30 bg-surface-container-lowest/60 p-6 backdrop-blur-xl">
        <dl class="grid grid-cols-1 gap-4 text-body-md md:grid-cols-2">
            <div>
                <dt class="font-label-sm text-label-sm uppercase tracking-[0.18em] text-outline">Cliente</dt>
                <dd class="mt-1 text-on-surface">{{ $cotizacion->nombre_cliente }}</dd>
            </div>
            <div>
                <dt class="font-label-sm text-label-sm uppercase tracking-[0.18em] text-outline">NIT / CI</dt>
                <dd class="mt-1 text-on-surface">{{ $cotizacion->nit_ci ?? '—' }}</dd>
            </div>
            <div>
                <dt class="font-label-sm text-label-sm uppercase tracking-[0.18em] text-outline">Vendedor</dt>
                <dd class="mt-1 text-on-surface">{{ $cotizacion->vendedor?->name ?? '—' }}</dd>
            </div>
            <div>
                <dt class="font-label-sm text-label-sm uppercase tracking-[0.18em] text-outline">Origen</dt>
                <dd class="mt-1 text-on-surface">
                    {{ $cotizacion->esSolicitudWeb() ? 'Catálogo web (solicitud del cliente)' : 'Mostrador' }}
                </dd>
            </div>
            <div>
                <dt class="font-label-sm text-label-sm uppercase tracking-[0.18em] text-outline">Estado</dt>
                <dd class="mt-1 text-on-surface">{{ $cotizacion->estado }}</dd>
            </div>
            @if ($cotizacion->aprobada_at)
                <div>
                    <dt class="font-label-sm text-label-sm uppercase tracking-[0.18em] text-outline">Aprobada</dt>
                    <dd class="mt-1 text-on-surface">
                        {{ $cotizacion->aprobada_at->format('d/m/Y H:i') }}
                        <span class="block text-on-surface-variant">{{ $cotizacion->aprobador?->name ?? '—' }}</span>
                    </dd>
                </div>
            @endif
            <div>
                <dt class="font-label-sm text-label-sm uppercase tracking-[0.18em] text-outline">Emisión</dt>
                <dd class="mt-1 text-on-surface">{{ $cotizacion->fecha_emision->format('d/m/Y H:i') }}</dd>
            </div>
            <div>
                <dt class="font-label-sm text-label-sm uppercase tracking-[0.18em] text-outline">Vence</dt>
                <dd class="mt-1 text-on-surface">{{ $cotizacion->fecha_vencimiento->format('d/m/Y') }} ({{ $cotizacion->validez_dias }} días)</dd>
            </div>
        </dl>
    </div>

    <div class="overflow-hidden rounded-obsidian-xl border border-outline-variant/30 bg-surface-container-lowest/60 backdrop-blur-xl">
        <div class="border-b border-outline-variant/30 bg-surface-container-low px-5 py-4">
            <h3 class="font-headline-sm text-headline-sm text-on-surface">Ítems</h3>
        </div>
        <table class="min-w-full text-body-md">
            <thead class="bg-surface-container-low">
                <tr class="text-left">
                    <th class="px-4 py-3.5 font-label-sm text-label-sm uppercase tracking-[0.18em] text-outline">Producto</th>
                    <th class="px-4 py-3.5 text-right font-label-sm text-label-sm uppercase tracking-[0.18em] text-outline">Cantidad</th>
                    <th class="px-4 py-3.5 text-right font-label-sm text-label-sm uppercase tracking-[0.18em] text-outline">P. unitario</th>
                    <th class="px-4 py-3.5 text-right font-label-sm text-label-sm uppercase tracking-[0.18em] text-outline">Subtotal</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($cotizacion->items as $item)
                    <tr class="border-b border-outline-variant/15 last:border-0">
                        <td class="px-4 py-3.5 text-on-surface">{{ $item->nombre }}</td>
                        <td class="px-4 py-3.5 text-right tabular-nums text-on-surface-variant">{{ $item->cantidad }}</td>
                        <td class="px-4 py-3.5 text-right tabular-nums text-on-surface-variant">{{ \App\Support\Dinero::formatear($item->precio_unitario) }}</td>
                        <td class="px-4 py-3.5 text-right tabular-nums text-on-surface">{{ \App\Support\Dinero::formatear($item->subtotal()) }}</td>
                    </tr>
                @endforeach
            </tbody>
            <tfoot>
                <tr class="bg-surface-container-low">
                    <td colspan="3" class="px-4 py-3.5 text-right font-label-md text-label-md uppercase tracking-[0.14em] text-outline">Subtotal</td>
                    <td class="px-4 py-3.5 text-right tabular-nums text-on-surface">{{ \App\Support\Dinero::formatear($cotizacion->subtotal) }}</td>
                </tr>
                <tr class="bg-surface-container-low">
                    <td colspan="3" class="px-4 py-3.5 text-right font-label-md text-label-md uppercase tracking-[0.14em] text-outline">Descuento</td>
                    <td class="px-4 py-3.5 text-right tabular-nums text-on-surface">{{ \App\Support\Dinero::formatear($cotizacion->descuento) }}</td>
                </tr>
                <tr class="bg-surface-container-low">
                    <td colspan="3" class="px-4 py-3.5 text-right font-label-md text-label-md uppercase tracking-[0.14em] text-outline">Total</td>
                    <td class="px-4 py-3.5 text-right font-headline-sm text-headline-sm tabular-nums text-on-surface">{{ \App\Support\Dinero::formatear($cotizacion->total) }}</td>
                </tr>
            </tfoot>
        </table>
    </div>
</div>
@endsection
