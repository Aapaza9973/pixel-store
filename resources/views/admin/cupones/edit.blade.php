@extends('layouts.app')

@section('title', 'Editar cupón')
@section('subtitle', $cupon->codigo)

@section('content')
<div class="max-w-3xl" x-data="{ tipo: '{{ old('tipo', $cupon->tipo) }}' }">
    <form method="POST" action="{{ route('admin.cupones.update', $cupon) }}" class="space-y-6">
        @csrf
        @method('PUT')

        <x-card title="Datos del cupón" :subtitle="'Usado '.$cupon->usos.' vez(ces)'">
            <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                <div>
                    <x-input-label for="codigo" value="Código" />
                    <x-text-input id="codigo" name="codigo" type="text" :value="old('codigo', $cupon->codigo)" class="mt-1.5 block w-full uppercase" />
                    <x-input-error :messages="$errors->get('codigo')" />
                </div>

                <div>
                    <x-input-label for="tipo" value="Tipo" />
                    <select name="tipo" id="tipo" x-model="tipo"
                            class="mt-1.5 w-full rounded-obsidian border border-outline-variant/30 bg-surface-container-low px-3 py-2 text-on-surface focus:border-primary-container focus:ring-2 focus:ring-primary-container/25">
                        <option value="porcentaje">Porcentaje</option>
                        <option value="monto">Monto fijo</option>
                    </select>
                    <x-input-error :messages="$errors->get('tipo')" />
                </div>

                <div>
                    <x-input-label for="valor">
                        Valor <span x-text="tipo === 'porcentaje' ? '(%)' : '(Bs)'">{{ old('tipo', $cupon->tipo) === 'monto' ? '(Bs)' : '(%)' }}</span>
                    </x-input-label>
                    <x-text-input id="valor" name="valor" type="number" step="0.01" min="0.01" :value="old('valor', $cupon->valor)" class="mt-1.5 block w-full" />
                    <p class="mt-1 font-body-sm text-body-sm text-on-surface-variant" x-text="tipo === 'porcentaje' ? 'Porcentaje sobre el subtotal (máx. 100).' : 'Monto en bolivianos.'"></p>
                    <x-input-error :messages="$errors->get('valor')" />
                </div>

                <div>
                    <x-input-label for="monto_minimo" value="Compra mínima (Bs)" />
                    <x-text-input id="monto_minimo" name="monto_minimo" type="number" step="0.01" min="0" :value="old('monto_minimo', $cupon->monto_minimo)" class="mt-1.5 block w-full" />
                    <x-input-error :messages="$errors->get('monto_minimo')" />
                </div>

                <div>
                    <x-input-label for="usos_maximos" value="Usos máximos" />
                    <x-text-input id="usos_maximos" name="usos_maximos" type="number" min="1" :value="old('usos_maximos', $cupon->usos_maximos)" class="mt-1.5 block w-full" />
                    <p class="mt-1 font-body-sm text-body-sm text-on-surface-variant">Vacío = sin límite de usos.</p>
                    <x-input-error :messages="$errors->get('usos_maximos')" />
                </div>

                <div>
                    <x-input-label for="vigente_desde" value="Vigente desde" />
                    <x-text-input id="vigente_desde" name="vigente_desde" type="datetime-local"
                                  :value="old('vigente_desde', $cupon->vigente_desde?->format('Y-m-d\TH:i'))" class="mt-1.5 block w-full" />
                    <x-input-error :messages="$errors->get('vigente_desde')" />
                </div>

                <div>
                    <x-input-label for="vigente_hasta" value="Vigente hasta" />
                    <x-text-input id="vigente_hasta" name="vigente_hasta" type="datetime-local"
                                  :value="old('vigente_hasta', $cupon->vigente_hasta?->format('Y-m-d\TH:i'))" class="mt-1.5 block w-full" />
                    <x-input-error :messages="$errors->get('vigente_hasta')" />
                </div>

                <div class="md:col-span-2">
                    <label class="inline-flex items-center gap-2 font-body-sm text-body-sm text-on-surface-variant">
                        <input type="checkbox" name="activo" value="1" @checked(old('activo', $cupon->activo))
                               class="rounded-sm border-outline-variant/40 bg-surface-container-low text-primary-container focus:ring-primary-container/40">
                        Activo
                    </label>
                    <x-input-error :messages="$errors->get('activo')" />
                </div>
            </div>
        </x-card>

        <div class="flex items-center gap-3">
            <button type="submit"
                    class="inline-flex items-center rounded-obsidian-lg bg-primary-container px-4 py-2.5 font-label-md text-label-md uppercase tracking-[0.14em] text-on-primary-container transition hover:bg-primary-container/90">
                Guardar cambios
            </button>
            <a href="{{ route('admin.cupones.index') }}"
               class="font-body-sm text-body-sm text-on-surface-variant transition hover:text-on-surface">Cancelar</a>
        </div>
    </form>
</div>
@endsection
