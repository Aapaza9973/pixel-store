<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="dark">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    {{-- Título --}}
    <title>@yield('title', 'Panel') — Pixel Store</title>

    {{-- Favicon --}}
    <link rel="icon" type="image/png" href="{{ asset('images/logo/pixel-icon-sm.png') }}">
    <link rel="apple-touch-icon" href="{{ asset('images/logo/pixel-icon-sm.png') }}">

    {{-- Meta / Open Graph --}}
    <meta name="description" content="Pixel Store — Todo el mundo tecnológico, pixel a pixel.">
    <meta property="og:image" content="{{ asset('images/logo/pixel-logo-horizontal.png') }}">

    {{-- Fonts --}}
    <link rel="preconnect" href="https://fonts.bunny.net">
    {{-- display=swap: el texto usa la fuente del sistema mientras baja la del sitio,
         en vez de quedar invisible. --}}
    <link href="https://fonts.bunny.net/css?family=space-grotesk:400,500,600,700|chakra-petch:400,500,600,700&amp;display=swap" rel="stylesheet" />

    {{-- Scripts --}}
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="antialiased bg-surface text-on-surface font-body-md">
    <a href="#contenido"
       class="sr-only focus:not-sr-only focus:fixed focus:left-4 focus:top-4 focus:z-[100] focus:rounded-obsidian-lg focus:bg-primary-container focus:px-4 focus:py-2 focus:font-label-md focus:text-label-md focus:uppercase focus:tracking-[0.14em] focus:text-on-primary-container">
        Ir al contenido
    </a>
    <div class="min-h-screen flex">

        {{-- SIDEBAR --}}
        <aside class="w-64 bg-surface-container-lowest/80 border-r border-outline-variant/30 backdrop-blur-xl flex flex-col">
            {{-- Logo --}}
            <div class="h-16 flex items-center px-4 border-b border-outline-variant/30">
                <a href="{{ route('dashboard') }}" class="flex items-center gap-3 group">
                    <img src="{{ asset('images/logo/pixel-icon-sm.png') }}"
                         alt="Pixel Store"
                         class="w-9 h-9 rounded-sm group-hover:scale-105 transition-transform">
                    <div class="flex flex-col leading-none">
                        <span class="font-headline-md text-headline-sm tracking-tight text-on-surface">PIXEL STORE</span>
                        <span class="font-label-sm text-label-sm uppercase tracking-[0.18em] text-outline">TECNOLOGÍA SERIA</span>
                    </div>
                </a>
            </div>

            {{-- Navegación --}}
            <nav class="flex-1 overflow-y-auto px-3 py-4 space-y-0.5">
                @php
                    $usuario = auth()->user();

                    $puede = static fn (?string $permiso): bool => $permiso === null
                        ? true
                        : (bool) $usuario?->can($permiso);

                    $grupos = [
                        'Inicio' => [
                            ['texto' => 'Dashboard', 'ruta' => 'dashboard', 'activo' => 'dashboard', 'icono' => 'home'],
                        ],

                        'Ventas' => [
                            ['texto' => 'Punto de Venta', 'ruta' => 'admin.ventas.create', 'activo' => 'admin.ventas.create', 'icono' => 'cash', 'permiso' => 'crear ventas'],
                            ['texto' => 'Ventas', 'ruta' => 'admin.ventas.index', 'activo' => 'admin.ventas.index', 'icono' => 'clipboard', 'permiso' => 'ver ventas'],
                            ['texto' => 'Caja', 'ruta' => 'admin.caja.index', 'activo' => 'admin.caja.*', 'icono' => 'credit-card', 'rol' => ['Admin', 'Cajero']],
                            ['texto' => 'Devoluciones', 'ruta' => 'admin.devoluciones.index', 'activo' => 'admin.devoluciones.*', 'icono' => 'refresh', 'permiso' => 'ver devoluciones'],
                        ],

                        'Pedidos web' => [
                            ['texto' => 'Pedidos web', 'ruta' => 'admin.pedidos-web.index', 'activo' => 'admin.pedidos-web.*', 'icono' => 'truck', 'permiso' => 'ver pedidos'],
                            ['texto' => 'Cotizaciones', 'ruta' => 'admin.cotizaciones.index', 'activo' => 'admin.cotizaciones.*', 'icono' => 'document', 'permiso' => 'ver cotizaciones'],
                            ['texto' => 'Cupones', 'ruta' => 'admin.cupones.index', 'activo' => 'admin.cupones.*', 'icono' => 'ticket', 'permiso' => 'ver cupones'],
                            ['texto' => 'Tarifas de envío', 'ruta' => 'admin.tarifas-envio.index', 'activo' => 'admin.tarifas-envio.*', 'icono' => 'adjustments', 'permiso' => 'ver tarifas'],
                        ],

                        'Catálogo' => [
                            ['texto' => 'Productos', 'ruta' => 'admin.productos.index', 'activo' => 'admin.productos.*', 'icono' => 'cube', 'permiso' => 'ver productos'],
                            ['texto' => 'Catálogo', 'ruta' => 'catalogo.index', 'activo' => 'catalogo.*', 'icono' => 'book-open'],
                        ],

                        'Inventario' => [
                            ['texto' => 'Inventario', 'ruta' => 'admin.inventario.index', 'activo' => 'admin.inventario.*', 'icono' => 'archive', 'permiso' => 'ver inventario'],
                            ['texto' => 'Alertas', 'ruta' => 'alertas.index', 'activo' => 'alertas.*', 'icono' => 'bell', 'permiso' => 'ver productos'],
                            ['texto' => 'Ubicaciones', 'ruta' => 'admin.ubicaciones.index', 'activo' => 'admin.ubicaciones.*', 'icono' => 'location', 'permiso' => 'ver ubicaciones'],
                            ['texto' => 'Números de Serie', 'ruta' => 'admin.series.index', 'activo' => 'admin.series.*', 'icono' => 'bookmark', 'permiso' => 'ver numeros-serie'],
                        ],

                        'Comercial' => [
                            ['texto' => 'Clientes', 'ruta' => 'admin.clientes.index', 'activo' => 'admin.clientes.*', 'icono' => 'users', 'permiso' => 'ver clientes'],
                            ['texto' => 'Proveedores', 'ruta' => 'admin.proveedores.index', 'activo' => 'admin.proveedores.*', 'icono' => 'office-building', 'permiso' => 'ver proveedores'],
                            ['texto' => 'Compras', 'ruta' => 'admin.compras.index', 'activo' => 'admin.compras.*', 'icono' => 'shopping-bag', 'permiso' => 'ver ordenes-compra'],
                        ],

                        'Finanzas' => [
                            ['texto' => 'Facturación', 'ruta' => 'admin.facturacion.index', 'activo' => 'admin.facturacion.*', 'icono' => 'document-text', 'permiso' => 'ver facturacion'],
                            ['texto' => 'Reportes', 'ruta' => 'admin.reportes.periodo', 'activo' => 'admin.reportes.*', 'icono' => 'chart-bar', 'permiso' => 'ver reportes'],
                        ],

                        'Administración' => [
                            ['texto' => 'Usuarios', 'ruta' => 'admin.usuarios.index', 'activo' => 'admin.usuarios.*', 'icono' => 'user-group', 'permiso' => 'ver usuarios'],
                            ['texto' => 'Auditoría', 'ruta' => 'admin.auditoria.index', 'activo' => 'admin.auditoria.*', 'icono' => 'shield-check', 'permiso' => 'ver auditoria'],
                        ],
                    ];

                    $visibles = static function (array $items) use ($puede, $usuario): array {
                        return array_values(array_filter($items, static function (array $item) use ($puede, $usuario): bool {
                            return Route::has($item['ruta'])
                                && $puede($item['permiso'] ?? null)
                                && (empty($item['rol']) || (bool) $usuario?->hasAnyRole($item['rol']));
                        }));
                    };
                @endphp

                @foreach ($grupos as $titulo => $items)
                    @php($delGrupo = $visibles($items))

                    @if ($delGrupo !== [])
                        <p class="px-3 pb-1.5 pt-4 font-label-sm text-label-sm font-semibold uppercase tracking-[0.18em] text-outline">
                            {{ $titulo }}
                        </p>

                        @foreach ($delGrupo as $item)
                            <x-nav-link :href="route($item['ruta'])"
                                        :active="request()->routeIs($item['activo'])"
                                        :icon="$item['icono']">
                                {{ $item['texto'] }}
                            </x-nav-link>
                        @endforeach
                    @endif
                @endforeach
            </nav>

            {{-- User info --}}
            <div class="border-t border-outline-variant/30 p-4">
                @auth
                    <div class="flex items-center gap-3">
                        <div class="w-9 h-9 rounded-full bg-primary-container flex items-center justify-center text-on-primary-container font-semibold text-body-sm">
                            {{ strtoupper(substr(auth()->user()->name, 0, 1)) }}
                        </div>
                        <div class="flex-1 min-w-0">
                            <p class="text-body-sm font-medium text-on-surface truncate">{{ auth()->user()->name }}</p>
                            <p class="font-label-sm text-label-sm text-outline truncate">
                                {{ auth()->user()->getRoleNames()->first() ?? 'Sin rol' }}
                            </p>
                        </div>
                    </div>
                    <form method="POST" action="{{ route('logout') }}" data-logout-form class="mt-3">
                        @csrf
                        <button type="submit" class="w-full text-left font-label-sm text-label-sm text-on-surface-variant hover:text-on-surface transition">
                            Cerrar sesión
                        </button>
                    </form>
                @else
                    {{-- El catálogo público usa este layout hasta que exista layouts.public. --}}
                    <a href="{{ route('login') }}"
                       class="inline-flex items-center font-label-sm text-label-sm uppercase tracking-[0.18em] text-on-surface-variant transition hover:text-on-surface">
                        Iniciar sesión
                    </a>
                @endauth
            </div>
        </aside>

        {{-- MAIN --}}
        <div class="flex-1 flex flex-col min-w-0">

            {{-- HEADER --}}
            <header class="h-16 bg-surface-container-lowest/60 border-b border-outline-variant/30 backdrop-blur-xl flex items-center justify-between px-6">
                <div>
                    <h1 class="font-headline-md text-headline-md text-on-surface">
                        @yield('title', 'Dashboard')
                    </h1>
                    @hasSection('subtitle')
                        <p class="text-body-sm text-on-surface-variant">@yield('subtitle')</p>
                    @endif
                </div>

                <div class="flex items-center gap-4">
                    {{-- Contador de favoritos del catálogo (deuda D3). --}}
                    @if (Route::has('catalogo.favoritos.index') && request()->routeIs('catalogo.*'))
                        <a href="{{ route('catalogo.favoritos.index') }}"
                           data-favoritos-contador="{{ $favoritosCount ?? 0 }}"
                           title="Favoritos: {{ $favoritosCount ?? 0 }}"
                           class="flex items-center gap-1.5 text-on-surface-variant transition hover:text-on-surface">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                      d="M4.318 6.318a4.5 4.5 0 000 6.364L12 20.364l7.682-7.682a4.5 4.5 0 00-6.364-6.364L12 7.636l-1.318-1.318a4.5 4.5 0 00-6.364 0z"/>
                            </svg>
                            <span class="min-w-[1.25rem] text-center font-label-sm text-label-sm tabular-nums">{{ $favoritosCount ?? 0 }}</span>
                        </a>
                    @endif

                    <a href="{{ route('alertas.index') }}" class="relative text-on-surface-variant hover:text-on-surface transition"
                       title="{{ $alertasNoLeidasCount ?? 0 }} alertas sin leer">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"/>
                        </svg>
                        @if (($alertasNoLeidasCount ?? 0) > 0)
                            <span class="absolute -top-1.5 -right-1.5 min-w-[1.1rem] h-[1.1rem] px-1 flex items-center justify-center text-[10px] font-bold text-white bg-red-500 rounded-full">
                                {{ $alertasNoLeidasCount > 99 ? '99+' : $alertasNoLeidasCount }}
                            </span>
                        @endif
                    </a>

                    <span class="font-label-sm text-label-sm text-outline">
                        v1.0 · {{ now()->format('d/m/Y') }}
                    </span>
                </div>
            </header>

            {{-- FLASH MESSAGES --}}
            @if (session('success'))
                <x-alert type="success" :message="session('success')" />
            @endif
            @if (session('error'))
                <x-alert type="error" :message="session('error')" />
            @endif
            @if (session('warning'))
                <x-alert type="warning" :message="session('warning')" />
            @endif

            {{-- CONTENT --}}
            <main id="contenido" tabindex="-1" class="flex-1 overflow-y-auto bg-surface p-6 focus:outline-hidden">
                {{ $slot ?? '' }}
                @yield('content')
            </main>

            {{-- FOOTER --}}
            <footer class="h-12 bg-surface-container-lowest/60 border-t border-outline-variant/30 flex items-center justify-between px-6 font-label-sm text-label-sm text-outline">
                <span>&copy; {{ date('Y') }} Pixel Store — Todo el mundo tecnológico, pixel a pixel</span>
                <span>Laravel {{ app()->version() }} · PostgreSQL</span>
            </footer>
        </div>
    </div>

    {{-- SESSION TIMEOUT --}}
    @auth
        <x-session-timeout :lifetime="config('session.lifetime', 30)" />
    @endauth
</body>
</html>
