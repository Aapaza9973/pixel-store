@extends('layouts.app')

@section('title', 'Editar tarifa de envío')
@section('subtitle', $tarifaEnvio->nombre)

@section('content')
<div class="max-w-3xl" x-data="{ tipo: '{{ old('tipo', $tarifaEnvio->tipo) }}' }">
    <form method="POST" action="{{ route('admin.tarifas-envio.update', $tarifaEnvio) }}" class="space-y-6">
        @csrf
        @method('PUT')

        <x-card title="Datos de la tarifa">
            <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                <div class="md:col-span-2">
                    <x-input-label for="nombre" value="Nombre" />
                    <x-text-input id="nombre" name="nombre" type="text" :value="old('nombre', $tarifaEnvio->nombre)" class="mt-1.5 block w-full" />
                    <x-input-error :messages="$errors->get('nombre')" />
                </div>

                <div>
                    <x-input-label for="tipo" value="Tipo" />
                    <select name="tipo" id="tipo" x-model="tipo"
                            class="mt-1.5 w-full rounded-obsidian border border-outline-variant/30 bg-surface-container-low px-3 py-2 text-on-surface focus:border-primary-container focus:ring-2 focus:ring-primary-container/25">
                        <option value="fija">Fija</option>
                        <option value="zona">Por zona</option>
                        <option value="gratis_desde">Gratis desde monto</option>
                    </select>
                    <x-input-error :messages="$errors->get('tipo')" />
                </div>

                <div>
                    <x-input-label for="monto" value="Monto (Bs)" />
                    <x-text-input id="monto" name="monto" type="number" step="0.01" min="0" :value="old('monto', $tarifaEnvio->monto)" class="mt-1.5 block w-full" />
                    <x-input-error :messages="$errors->get('monto')" />
                </div>

                <div x-show="tipo === 'zona'" x-cloak>
                    <x-input-label for="zona" value="Zona" />
                    <x-text-input id="zona" name="zona" type="text" :value="old('zona', $tarifaEnvio->zona)" class="mt-1.5 block w-full" />
                    <x-input-error :messages="$errors->get('zona')" />
                </div>

                <div x-show="tipo === 'gratis_desde'" x-cloak>
                    <x-input-label for="monto_minimo" value="Envío gratis desde (Bs)" />
                    <x-text-input id="monto_minimo" name="monto_minimo" type="number" step="0.01" min="0" :value="old('monto_minimo', $tarifaEnvio->monto_minimo)" class="mt-1.5 block w-full" />
                    <x-input-error :messages="$errors->get('monto_minimo')" />
                </div>

                <div class="md:col-span-2">
                    <label class="inline-flex items-center gap-2 font-body-sm text-body-sm text-on-surface-variant">
                        <input type="checkbox" name="activo" value="1" @checked(old('activo', $tarifaEnvio->activo))
                               class="rounded-sm border-outline-variant/40 bg-surface-container-low text-primary-container focus:ring-primary-container/40">
                        Activa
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
            <a href="{{ route('admin.tarifas-envio.index') }}"
               class="font-body-sm text-body-sm text-on-surface-variant transition hover:text-on-surface">Cancelar</a>
        </div>
    </form>
</div>
@endsection
