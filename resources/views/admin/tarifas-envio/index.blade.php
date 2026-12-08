@extends('layouts.app')

@section('title', 'Tarifas de envío')
@section('subtitle', 'Costo del delivery del catálogo')

@section('content')
<div class="space-y-6">
    <div class="flex items-center justify-between">
        <div>
            <p class="font-label-sm text-label-sm uppercase tracking-[0.18em] text-outline">Catálogo</p>
            <h2 class="mt-1 font-headline-md text-headline-md text-on-surface">Tarifas de envío</h2>
        </div>

        @can('crear tarifas')
            <a href="{{ route('admin.tarifas-envio.create') }}"
               class="inline-flex items-center gap-2 rounded-obsidian-lg bg-primary-container px-4 py-2.5 font-label-md text-label-md uppercase tracking-[0.14em] text-on-primary-container shadow-[inset_0_1px_0_rgba(255,255,255,0.2),0_0_20px_rgba(37,99,235,0.35)] transition hover:bg-primary-container/90">
                Nueva tarifa
            </a>
        @endcan
    </div>

    <x-card title="Tarifas configuradas" :subtitle="$tarifas->total().' tarifa(s)'">
        <div class="overflow-x-auto">
            <table class="min-w-full text-body-md">
                <thead class="bg-surface-container-low">
                    <tr>
                        <th class="px-4 py-3 text-left font-label-sm text-label-sm uppercase tracking-[0.18em] text-outline">Tarifa</th>
                        <th class="px-4 py-3 text-left font-label-sm text-label-sm uppercase tracking-[0.18em] text-outline">Tipo</th>
                        <th class="px-4 py-3 text-right font-label-sm text-label-sm uppercase tracking-[0.18em] text-outline">Monto</th>
                        <th class="px-4 py-3 text-left font-label-sm text-label-sm uppercase tracking-[0.18em] text-outline">Condición</th>
                        <th class="px-4 py-3 text-center font-label-sm text-label-sm uppercase tracking-[0.18em] text-outline">Estado</th>
                        <th class="px-4 py-3 text-right font-label-sm text-label-sm uppercase tracking-[0.18em] text-outline">Acciones</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-outline-variant/15">
                    @forelse ($tarifas as $tarifa)
                        <tr class="transition hover:bg-primary-container/[0.04]">
                            <td class="px-4 py-3.5 font-body-md text-body-md text-on-surface">{{ $tarifa->nombre }}</td>
                            <td class="px-4 py-3.5 text-on-surface-variant">{{ $tarifa->etiquetaTipo() }}</td>
                            <td class="px-4 py-3.5 text-right tabular-nums text-on-surface">
                                {{ \App\Support\Dinero::formatear((float) $tarifa->monto) }}
                            </td>
                            <td class="px-4 py-3.5 text-on-surface-variant">
                                @if ($tarifa->tipo === \App\Models\TarifaEnvio::GRATIS_DESDE)
                                    Gratis desde {{ \App\Support\Dinero::formatear((float) $tarifa->monto_minimo) }}
                                @elseif ($tarifa->tipo === \App\Models\TarifaEnvio::ZONA)
                                    Zona: {{ $tarifa->zona }}
                                @else
                                    —
                                @endif
                            </td>
                            <td class="px-4 py-3.5 text-center">
                                @if ($tarifa->activo)
                                    <span class="inline-flex items-center gap-1.5 rounded-obsidian border border-emerald-500/25 bg-emerald-500/10 px-2 py-1 font-label-sm text-label-sm uppercase tracking-[0.14em] text-emerald-400">
                                        <span class="h-1.5 w-1.5 rounded-full bg-emerald-500"></span>
                                        Activa
                                    </span>
                                @else
                                    <span class="inline-flex items-center gap-1.5 rounded-obsidian border border-outline-variant/30 bg-surface-container-low px-2 py-1 font-label-sm text-label-sm uppercase tracking-[0.14em] text-outline">
                                        Inactiva
                                    </span>
                                @endif
                            </td>
                            <td class="px-4 py-3.5 text-right">
                                <div class="inline-flex items-center justify-end gap-3">
                                    @can('editar tarifas')
                                        <a href="{{ route('admin.tarifas-envio.edit', $tarifa) }}"
                                           class="text-body-sm text-on-surface-variant transition hover:text-on-surface">
                                            Editar
                                        </a>
                                    @endcan

                                    @can('eliminar tarifas')
                                        <form method="POST" action="{{ route('admin.tarifas-envio.destroy', $tarifa) }}"
                                              onsubmit="return confirm('¿Eliminar la tarifa {{ $tarifa->nombre }}?')" class="inline">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="text-body-sm text-error transition hover:text-error/80">
                                                Eliminar
                                            </button>
                                        </form>
                                    @endcan
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-4 py-16 text-center font-body-sm text-body-sm text-on-surface-variant">
                                No hay tarifas configuradas. El checkout bloqueará el delivery hasta que cargues una.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <p class="mt-4 font-body-sm text-body-sm text-on-surface-variant">
            El retiro en tienda siempre es sin costo. Para delivery se usa la tarifa por zona que coincida
            con la dirección; si no hay, la fija; si tampoco, «gratis desde monto».
        </p>

        @if ($tarifas->hasPages())
            <div class="mt-4">{{ $tarifas->links() }}</div>
        @endif
    </x-card>
</div>
@endsection
