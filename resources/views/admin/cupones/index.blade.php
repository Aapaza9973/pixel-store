@extends('layouts.app')

@section('title', 'Cupones')
@section('subtitle', 'Campañas de descuento del catálogo')

@section('content')
<div class="space-y-6">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <p class="font-label-sm text-label-sm uppercase tracking-[0.18em] text-outline">Catálogo</p>
            <h2 class="mt-1 font-headline-md text-headline-md text-on-surface">Cupones</h2>
        </div>

        @can('crear cupones')
            <a href="{{ route('admin.cupones.create') }}"
               class="inline-flex items-center gap-2 rounded-obsidian-lg bg-primary-container px-4 py-2.5 font-label-md text-label-md uppercase tracking-[0.14em] text-on-primary-container shadow-[inset_0_1px_0_rgba(255,255,255,0.2),0_0_20px_rgba(37,99,235,0.35)] transition hover:bg-primary-container/90">
                Nuevo cupón
            </a>
        @endcan
    </div>

    <x-card title="Cupones" :subtitle="$cupones->total().' cupón(es)'">
        <form method="GET" action="{{ route('admin.cupones.index') }}" class="mb-4 flex flex-wrap items-end gap-3">
            <div class="min-w-[200px] flex-1">
                <label for="buscar" class="block font-label-sm text-label-sm uppercase tracking-[0.18em] text-outline">Buscar</label>
                <input id="buscar" name="buscar" type="text" maxlength="40"
                       value="{{ $filtros['buscar'] ?? '' }}" placeholder="Código"
                       class="mt-2 w-full rounded-obsidian-lg border border-outline-variant/40 bg-surface-container-low px-3 py-2 font-body-sm text-body-sm text-on-surface placeholder:text-outline focus:border-primary-container focus:outline-hidden">
            </div>

            <div>
                <label for="estado" class="block font-label-sm text-label-sm uppercase tracking-[0.18em] text-outline">Estado</label>
                <select id="estado" name="estado"
                        class="mt-2 rounded-obsidian-lg border border-outline-variant/40 bg-surface-container-low px-3 py-2 font-body-sm text-body-sm text-on-surface focus:border-primary-container focus:outline-hidden">
                    <option value="">Todos</option>
                    <option value="activos" @selected(($filtros['estado'] ?? '') === 'activos')>Activos</option>
                    <option value="inactivos" @selected(($filtros['estado'] ?? '') === 'inactivos')>Inactivos</option>
                    <option value="agotados" @selected(($filtros['estado'] ?? '') === 'agotados')>Agotados</option>
                </select>
            </div>

            <button type="submit"
                    class="rounded-obsidian-lg border border-outline-variant/40 px-4 py-2 font-body-sm text-body-sm text-on-surface-variant transition hover:text-on-surface">
                Filtrar
            </button>
        </form>

        <div class="overflow-x-auto">
            <table class="min-w-full text-body-md">
                <thead class="bg-surface-container-low">
                    <tr>
                        <th class="px-4 py-3 text-left font-label-sm text-label-sm uppercase tracking-[0.18em] text-outline">Código</th>
                        <th class="px-4 py-3 text-left font-label-sm text-label-sm uppercase tracking-[0.18em] text-outline">Descuento</th>
                        <th class="px-4 py-3 text-left font-label-sm text-label-sm uppercase tracking-[0.18em] text-outline">Condiciones</th>
                        <th class="px-4 py-3 text-right font-label-sm text-label-sm uppercase tracking-[0.18em] text-outline">Usos</th>
                        <th class="px-4 py-3 text-left font-label-sm text-label-sm uppercase tracking-[0.18em] text-outline">Vigencia</th>
                        <th class="px-4 py-3 text-center font-label-sm text-label-sm uppercase tracking-[0.18em] text-outline">Estado</th>
                        <th class="px-4 py-3 text-right font-label-sm text-label-sm uppercase tracking-[0.18em] text-outline">Acciones</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-outline-variant/15">
                    @forelse ($cupones as $cupon)
                        <tr class="transition hover:bg-primary-container/[0.04]">
                            <td class="px-4 py-3.5 font-body-md text-body-md text-on-surface">{{ $cupon->codigo }}</td>
                            <td class="px-4 py-3.5 text-on-surface-variant">{{ $cupon->etiquetaValor() }}</td>
                            <td class="px-4 py-3.5 text-on-surface-variant">
                                @if ($cupon->monto_minimo !== null)
                                    Desde {{ \App\Support\Dinero::formatear((float) $cupon->monto_minimo) }}
                                @else
                                    —
                                @endif
                            </td>
                            <td class="px-4 py-3.5 text-right tabular-nums text-on-surface">
                                {{ $cupon->usos }} / {{ $cupon->usos_maximos ?? '∞' }}
                            </td>
                            <td class="px-4 py-3.5 text-on-surface-variant">
                                @if ($cupon->vigente_desde || $cupon->vigente_hasta)
                                    {{ $cupon->vigente_desde?->format('d/m/Y') ?? '—' }}
                                    →
                                    {{ $cupon->vigente_hasta?->format('d/m/Y') ?? '—' }}
                                @else
                                    Sin límite
                                @endif
                            </td>
                            <td class="px-4 py-3.5 text-center">
                                @if ($cupon->estaAgotado())
                                    <span class="inline-flex items-center gap-1.5 rounded-obsidian border border-error/30 bg-error/10 px-2 py-1 font-label-sm text-label-sm uppercase tracking-[0.14em] text-error">
                                        Agotado
                                    </span>
                                @elseif ($cupon->estaVigente())
                                    <span class="inline-flex items-center gap-1.5 rounded-obsidian border border-emerald-500/25 bg-emerald-500/10 px-2 py-1 font-label-sm text-label-sm uppercase tracking-[0.14em] text-emerald-400">
                                        <span class="h-1.5 w-1.5 rounded-full bg-emerald-500"></span>
                                        Vigente
                                    </span>
                                @else
                                    <span class="inline-flex items-center gap-1.5 rounded-obsidian border border-outline-variant/30 bg-surface-container-low px-2 py-1 font-label-sm text-label-sm uppercase tracking-[0.14em] text-outline">
                                        Inactivo
                                    </span>
                                @endif
                            </td>
                            <td class="px-4 py-3.5 text-right">
                                <div class="inline-flex items-center justify-end gap-3">
                                    @can('editar cupones')
                                        <a href="{{ route('admin.cupones.edit', $cupon) }}"
                                           class="text-body-sm text-on-surface-variant transition hover:text-on-surface">
                                            Editar
                                        </a>
                                    @endcan

                                    @can('eliminar cupones')
                                        <form method="POST" action="{{ route('admin.cupones.destroy', $cupon) }}"
                                              onsubmit="return confirm('¿Eliminar el cupón {{ $cupon->codigo }}?')" class="inline">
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
                            <td colspan="7" class="px-4 py-16 text-center font-body-sm text-body-sm text-on-surface-variant">
                                No hay cupones que coincidan con los filtros.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($cupones->hasPages())
            <div class="mt-4">{{ $cupones->links() }}</div>
        @endif
    </x-card>
</div>
@endsection
