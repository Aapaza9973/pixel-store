@extends('layouts.public')

@section('title', 'Quiénes somos')
@section('description', 'Pixel Store vende componentes, almacenamiento y periféricos en La Paz, Bolivia. Dónde estamos, cómo comprar y cómo contactarnos.')

{{--
    TEXTO EDITABLE
    Cambiá los párrafos de abajo. La dirección, la ciudad, el horario y el
    contacto salen de config/tienda.php: no los repitas acá.
--}}

@section('content')
    <div class="mx-auto max-w-3xl">

        <header class="border-b border-outline-variant/20 pb-6">
            <p class="font-label-md text-label-md uppercase tracking-[0.16em] text-primary">// La tienda</p>
            <h1 class="mt-3 font-headline-lg text-headline-lg tracking-tight text-on-surface sm:text-headline-xl">
                Quiénes somos
            </h1>
            <p class="mt-4 font-body-lg text-body-lg leading-relaxed text-on-surface-variant">
                Pixel Store vende componentes, almacenamiento y periféricos para armar y mejorar tu equipo.
                Atendemos en {{ config('tienda.direccion') }}, {{ config('tienda.ciudad') }}.
            </p>
        </header>

        <div class="mt-8 space-y-8">

            <section id="la-tienda">
                <h2 class="font-headline-sm text-headline-sm text-on-surface">La tienda</h2>
                <p class="mt-2 font-body-md text-body-md leading-relaxed text-on-surface-variant">
                    Estamos en {{ config('tienda.direccion') }}, {{ config('tienda.ciudad') }}.
                    Atendemos de {{ config('tienda.horario') }}.
                </p>
                <p class="mt-2 font-body-md text-body-md leading-relaxed text-on-surface-variant">
                    El catálogo muestra el stock de la tienda: si un producto aparece disponible, hay
                    unidades para vender. Cada ficha trae la ficha técnica del fabricante para que
                    compares antes de comprar.
                </p>
            </section>

            <section id="como-comprar">
                <h2 class="font-headline-sm text-headline-sm text-on-surface">Cómo comprar</h2>
                <ol class="mt-3 space-y-3 font-body-md text-body-md leading-relaxed text-on-surface-variant">
                    <li class="flex gap-3">
                        <span class="font-label-md text-label-md tabular-nums text-primary">1</span>
                        <span>
                            Elegí el producto en el
                            <a href="{{ route('catalogo.index') }}" class="text-secondary underline-offset-2 hover:underline">catálogo</a>
                            y agregalo al carrito.
                        </span>
                    </li>
                    <li class="flex gap-3">
                        <span class="font-label-md text-label-md tabular-nums text-primary">2</span>
                        <span>
                            Completá el pedido con tus datos. No hace falta crear una cuenta: el número
                            de pedido y el enlace llegan al correo que indiques.
                        </span>
                    </li>
                    <li class="flex gap-3">
                        <span class="font-label-md text-label-md tabular-nums text-primary">3</span>
                        <span>
                            Pagá por QR o por transferencia con comprobante, y coordinamos el retiro en
                            tienda o el delivery.
                        </span>
                    </li>
                </ol>
                <p class="mt-3 font-body-md text-body-md leading-relaxed text-on-surface-variant">
                    Si ya hiciste un pedido, podés seguirlo en
                    <a href="{{ route('pedido.mi') }}" class="text-secondary underline-offset-2 hover:underline">Mi pedido</a>.
                    Las condiciones de compra están en los
                    <a href="{{ route('legal.terminos') }}" class="text-secondary underline-offset-2 hover:underline">términos y condiciones</a>.
                </p>
            </section>

            @include('publico._contacto')
        </div>
    </div>
@endsection
