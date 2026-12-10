@extends('layouts.app')

@section('title', 'Editar producto')
@section('subtitle', $producto->nombre)

@section('content')
<div class="max-w-4xl"
     x-data="productoForm({
         atributosPorCategoria: @js($atributosPorCategoria),
         seleccionada: @js(old('categoria_id', $producto->categoria_id)),
         valores: @js(old('atributos', $valoresActuales))
     })">
    <form method="POST" action="{{ route('admin.productos.update', $producto) }}" enctype="multipart/form-data" class="space-y-6">
        @csrf
        @method('PUT')

        {{-- Datos generales --}}
        <div class="rounded-obsidian-xl border border-outline-variant/30 bg-surface-container-lowest/60 p-6 space-y-5">
            <h3 class="text-sm font-semibold text-on-surface-variant uppercase tracking-wider">Información básica</h3>

            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                <div class="md:col-span-2">
                    <label for="nombre" class="block text-sm font-medium text-on-surface-variant mb-1.5">
                        Nombre <span class="text-error">*</span>
                    </label>
                    <input type="text" name="nombre" id="nombre" value="{{ old('nombre', $producto->nombre) }}"
                           class="w-full px-3 py-2 rounded-obsidian border border-outline-variant/30 bg-surface-container-low text-on-surface focus:border-primary-container focus:ring-2 focus:ring-primary-container/25 focus:outline-hidden">
                    @error('nombre') <p class="mt-1 text-xs text-error">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="sku" class="block text-sm font-medium text-on-surface-variant mb-1.5">SKU</label>
                    <input type="text" name="sku" id="sku" value="{{ old('sku', $producto->sku) }}"
                           class="w-full px-3 py-2 rounded-obsidian border border-outline-variant/30 bg-surface-container-low text-on-surface focus:border-primary-container focus:ring-2 focus:ring-primary-container/25 focus:outline-hidden">
                    @error('sku') <p class="mt-1 text-xs text-error">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="categoria_id" class="block text-sm font-medium text-on-surface-variant mb-1.5">
                        Categoría <span class="text-error">*</span>
                    </label>
                    <select name="categoria_id" id="categoria_id" x-model="categoriaSeleccionada"
                            class="w-full px-3 py-2 rounded-obsidian border border-outline-variant/30 bg-surface-container-low text-on-surface focus:border-primary-container focus:ring-2 focus:ring-primary-container/25 focus:outline-hidden">
                        @foreach ($categorias as $cat)
                            <option value="{{ $cat->id }}" {{ old('categoria_id', $producto->categoria_id) == $cat->id ? 'selected' : '' }}>
                                {{ $cat->nombre }}
                            </option>
                        @endforeach
                    </select>
                    @error('categoria_id') <p class="mt-1 text-xs text-error">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="marca_id" class="block text-sm font-medium text-on-surface-variant mb-1.5">Marca</label>
                    <select name="marca_id" id="marca_id"
                            class="w-full px-3 py-2 rounded-obsidian border border-outline-variant/30 bg-surface-container-low text-on-surface focus:border-primary-container focus:ring-2 focus:ring-primary-container/25 focus:outline-hidden">
                        <option value="">Sin marca</option>
                        @foreach ($marcas as $marca)
                            <option value="{{ $marca->id }}" {{ old('marca_id', $producto->marca_id) == $marca->id ? 'selected' : '' }}>
                                {{ $marca->nombre }}
                            </option>
                        @endforeach
                    </select>
                    @error('marca_id') <p class="mt-1 text-xs text-error">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="codigo_barras" class="block text-sm font-medium text-on-surface-variant mb-1.5">Código de barras</label>
                    <input type="text" name="codigo_barras" id="codigo_barras" value="{{ old('codigo_barras', $producto->codigo_barras) }}"
                           class="w-full px-3 py-2 rounded-obsidian border border-outline-variant/30 bg-surface-container-low text-on-surface focus:border-primary-container focus:ring-2 focus:ring-primary-container/25 focus:outline-hidden">
                </div>
            </div>

            <div>
                <label for="descripcion" class="block text-sm font-medium text-on-surface-variant mb-1.5">Descripción</label>
                <textarea name="descripcion" id="descripcion" rows="3"
                          class="w-full px-3 py-2 rounded-obsidian border border-outline-variant/30 bg-surface-container-low text-on-surface focus:border-primary-container focus:ring-2 focus:ring-primary-container/25 focus:outline-hidden">{{ old('descripcion', $producto->descripcion) }}</textarea>
            </div>

            <div class="space-y-3">
                <label for="imagen" class="block text-sm font-medium text-on-surface-variant">Imagen principal</label>

                @php $fotoActual = $producto->fotoPrincipal(); @endphp
                @if ($fotoActual)
                    <div class="flex items-center gap-3">
                        <img src="{{ $fotoActual->url() }}"
                             alt="{{ $fotoActual->alt ?? $producto->nombre }}"
                             class="w-20 h-20 object-cover rounded-obsidian-lg border border-outline-variant/15">
                        <span class="text-xs text-outline">Imagen actual</span>
                    </div>
                @endif

                <input type="file" name="imagen" id="imagen" accept="image/*"
                       class="w-full text-sm text-on-surface-variant file:mr-3 file:py-2 file:px-3 file:rounded-obsidian-lg file:border-0 file:bg-surface-container-low file:text-on-surface hover:file:bg-surface-container">
                <p class="mt-1 text-xs text-outline">Reemplaza a la foto principal actual: el catálogo la muestra al instante.</p>
                @error('imagen') <p class="mt-1 text-xs text-error">{{ $message }}</p> @enderror
            </div>
        </div>

        {{-- Precios y stock --}}
        <div class="rounded-obsidian-xl border border-outline-variant/30 bg-surface-container-lowest/60 p-6 space-y-5">
            <h3 class="text-sm font-semibold text-on-surface-variant uppercase tracking-wider">Precios y stock</h3>

            <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
                <div>
                    <label for="precio_unitario" class="block text-sm font-medium text-on-surface-variant mb-1.5">
                        Precio <span class="text-error">*</span>
                    </label>
                    <input type="number" step="0.01" name="precio_unitario" id="precio_unitario" value="{{ old('precio_unitario', $producto->precio_unitario) }}"
                           class="w-full px-3 py-2 rounded-obsidian border border-outline-variant/30 bg-surface-container-low text-on-surface focus:border-primary-container focus:ring-2 focus:ring-primary-container/25 focus:outline-hidden">
                    @error('precio_unitario') <p class="mt-1 text-xs text-error">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="costo" class="block text-sm font-medium text-on-surface-variant mb-1.5">Costo</label>
                    <input type="number" step="0.01" name="costo" id="costo" value="{{ old('costo', $producto->costo) }}"
                           class="w-full px-3 py-2 rounded-obsidian border border-outline-variant/30 bg-surface-container-low text-on-surface focus:border-primary-container focus:ring-2 focus:ring-primary-container/25 focus:outline-hidden">
                    @error('costo') <p class="mt-1 text-xs text-error">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="stock" class="block text-sm font-medium text-on-surface-variant mb-1.5">
                        Stock <span class="text-error">*</span>
                    </label>
                    <input type="number" name="stock" id="stock" value="{{ old('stock', $producto->stock) }}"
                           class="w-full px-3 py-2 rounded-obsidian border border-outline-variant/30 bg-surface-container-low text-on-surface focus:border-primary-container focus:ring-2 focus:ring-primary-container/25 focus:outline-hidden">
                    @error('stock') <p class="mt-1 text-xs text-error">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="umbral_alerta" class="block text-sm font-medium text-on-surface-variant mb-1.5">
                        Umbral alerta <span class="text-error">*</span>
                    </label>
                    <input type="number" name="umbral_alerta" id="umbral_alerta" value="{{ old('umbral_alerta', $producto->umbral_alerta) }}"
                           class="w-full px-3 py-2 rounded-obsidian border border-outline-variant/30 bg-surface-container-low text-on-surface focus:border-primary-container focus:ring-2 focus:ring-primary-container/25 focus:outline-hidden">
                    @error('umbral_alerta') <p class="mt-1 text-xs text-error">{{ $message }}</p> @enderror
                </div>
            </div>

            <div>
                <label for="ubicacion_id" class="block text-sm font-medium text-on-surface-variant mb-1.5">
                    Ubicación para el ajuste de stock
                </label>
                <select name="ubicacion_id" id="ubicacion_id"
                        class="w-full px-3 py-2 rounded-obsidian border border-outline-variant/30 bg-surface-container-low text-on-surface focus:border-primary-container focus:ring-2 focus:ring-primary-container/25 focus:outline-hidden">
                    <option value="">Usar ubicación primaria (Tienda)</option>
                    @foreach (['tienda' => 'Tienda', 'deposito' => 'Depósito'] as $tipo => $etiqueta)
                        @php $grupo = $ubicaciones->where('tipo', $tipo); @endphp
                        @if ($grupo->isNotEmpty())
                            <optgroup label="{{ $etiqueta }}">
                                @foreach ($grupo as $ubicacion)
                                    <option value="{{ $ubicacion->id }}" @selected(old('ubicacion_id', $ubicacionActual) == $ubicacion->id)>
                                        {{ $ubicacion->nombre_completo }}
                                    </option>
                                @endforeach
                            </optgroup>
                        @endif
                    @endforeach
                </select>
                @error('ubicacion_id') <p class="mt-1 text-xs text-error">{{ $message }}</p> @enderror
            </div>

            <div class="flex items-center gap-6">
                <label class="inline-flex items-center gap-2 cursor-pointer">
                    <input type="checkbox" name="maneja_numero_serie" value="1" {{ old('maneja_numero_serie', $producto->maneja_numero_serie) ? 'checked' : '' }}
                           class="rounded-sm bg-surface-container-low border-outline-variant/30 text-primary-container focus:ring-primary-container/40">
                    <span class="text-sm text-on-surface-variant">Maneja número de serie</span>
                </label>

                <label class="inline-flex items-center gap-2 cursor-pointer">
                    <input type="checkbox" name="visible_catalogo" value="1" {{ old('visible_catalogo', $producto->visible_catalogo) ? 'checked' : '' }}
                           class="rounded-sm bg-surface-container-low border-outline-variant/30 text-primary-container focus:ring-primary-container/40">
                    <span class="text-sm text-on-surface-variant">Visible en catálogo</span>
                </label>

                @error('visible_catalogo')
                    <p role="alert" class="text-xs text-error">{{ $message }}</p>
                @enderror

                <div x-data="{ oculto: {{ old('ocultar_si_sin_stock', $producto->ocultar_si_sin_stock) ? 'true' : 'false' }} }" class="flex flex-col">
                    <label class="inline-flex items-center gap-2 cursor-pointer">
                        <input type="checkbox" name="ocultar_si_sin_stock" value="1" x-model="oculto"
                               class="rounded-sm bg-surface-container-low border-outline-variant/30 text-primary-container focus:ring-primary-container/40">
                        <span class="text-sm text-on-surface-variant">Ocultar si no hay stock</span>
                    </label>
                    <span x-show="oculto" x-cloak class="text-xs text-outline">Se ocultará del catálogo cuando el stock llegue a 0.</span>
                </div>
            </div>
        </div>

        @include('admin.productos.partials.atributos')

        {{-- Botones --}}
        <div class="flex items-center gap-3">
            <button type="submit"
                    class="px-4 py-2 bg-primary-container hover:bg-primary-container/90 text-on-primary-container text-sm font-medium rounded-obsidian-lg transition">
                Actualizar producto
            </button>
            <a href="{{ route('admin.productos.index') }}"
               class="px-4 py-2 border border-outline-variant/30 bg-surface-container-low text-on-surface-variant text-sm font-medium rounded-obsidian-lg transition">
                Cancelar
            </a>
        </div>
    </form>

    {{-- Sprint 2: galería de imágenes (formulario aparte del CRUD de producto). --}}
    <div class="mt-6 rounded-obsidian-xl border border-outline-variant/30 bg-surface-container-lowest/60 p-6 space-y-5"
         x-data="{
             previews: [],
             previsualizar(event) {
                 this.previews = Array.from(event.target.files || []).map((archivo) => URL.createObjectURL(archivo));
             }
         }">
        <div class="flex items-center justify-between">
            <h3 class="text-sm font-semibold text-on-surface-variant uppercase tracking-wider">
                Imágenes del producto
            </h3>
            <span class="text-xs text-outline">{{ $producto->imagenesGaleria->count() }} imagen(es)</span>
        </div>

        @if ($producto->imagenesGaleria->isNotEmpty())
            <div class="grid grid-cols-2 md:grid-cols-4 gap-3">
                @foreach ($producto->imagenesGaleria as $imagen)
                    <div class="relative group rounded-obsidian-lg overflow-hidden border border-outline-variant/15 bg-surface-container-low">
                        <img src="{{ asset('storage/'.$imagen->path) }}"
                             alt="{{ $imagen->alt ?? $producto->nombre }}"
                             class="aspect-square w-full object-cover">

                        @if ($imagen->es_principal)
                            <span class="absolute top-1.5 left-1.5 px-1.5 py-0.5 text-[10px] font-semibold uppercase tracking-wider rounded-sm bg-primary-container text-on-surface">
                                Principal
                            </span>
                        @endif

                        @unless ($imagen->es_principal)
                            <form method="POST"
                                  action="{{ route('admin.productos.imagenes.principal', [$producto, $imagen]) }}"
                                  class="absolute bottom-1.5 left-1.5">
                                @csrf
                                <button type="submit"
                                        class="px-1.5 py-0.5 text-[10px] font-semibold uppercase tracking-wider rounded-sm bg-surface-container-lowest/90 text-secondary hover:text-on-surface transition">
                                    Hacer principal
                                </button>
                            </form>
                        @endunless

                        <form method="POST"
                              action="{{ route('admin.productos.imagenes.destroy', [$producto, $imagen]) }}"
                              onsubmit="return confirm('¿Eliminar esta imagen?')"
                              class="absolute bottom-1.5 right-1.5">
                            @csrf
                            @method('DELETE')
                            <button type="submit"
                                    class="px-1.5 py-0.5 text-[10px] font-semibold uppercase tracking-wider rounded-sm bg-surface-container-lowest/90 text-error hover:text-error/80 transition">
                                Quitar
                            </button>
                        </form>
                    </div>
                @endforeach
            </div>
        @else
            <p class="text-sm text-outline">Todavía no hay imágenes cargadas.</p>
        @endif

        <form method="POST" action="{{ route('admin.productos.imagenes.store', $producto) }}"
              enctype="multipart/form-data" class="space-y-3">
            @csrf

            <div>
                <label for="imagenes" class="block text-sm font-medium text-on-surface-variant mb-1.5">
                    Subir imágenes <span class="text-outline text-xs">(hasta 5, máx. 4 MB c/u)</span>
                </label>
                <input type="file" name="imagenes[]" id="imagenes" multiple accept="image/*"
                       x-on:change="previsualizar($event)"
                       class="w-full px-3 py-2 border border-outline-variant/30 bg-surface-container-low rounded-obsidian-lg text-on-surface-variant text-sm focus:border-primary-container focus:outline-hidden">
                @error('imagenes') <p class="mt-1 text-xs text-error">{{ $message }}</p> @enderror
                @error('imagenes.*') <p class="mt-1 text-xs text-error">{{ $message }}</p> @enderror
            </div>

            <template x-if="previews.length > 0">
                <div class="grid grid-cols-2 md:grid-cols-5 gap-2">
                    <template x-for="(src, index) in previews" :key="index">
                        <img :src="src" alt="Previsualización"
                             class="aspect-square w-full rounded-obsidian-lg object-cover border border-outline-variant/30">
                    </template>
                </div>
            </template>

            <button type="submit"
                    class="px-4 py-2 border border-outline-variant/30 bg-surface-container-low text-on-surface text-sm font-medium rounded-obsidian-lg transition">
                Subir imágenes
            </button>
        </form>
    </div>
</div>
@endsection
