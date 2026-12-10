@extends('layouts.public')

@section('title', 'Devoluciones y garantías')
@section('description', 'Plazos, condiciones y revisión técnica para devolver o cambiar un producto comprado en Pixel Store, incluidos los equipos con número de serie.')

@section('content')
    <div class="grid gap-10 lg:grid-cols-[16rem_minmax(0,1fr)]">
        @include('publico._nav-legal', ['actual' => 'devoluciones'])

        <article class="min-w-0">
            <header class="border-b border-outline-variant/20 pb-6">
                <p class="font-label-md text-label-md uppercase tracking-[0.16em] text-primary">// Legal</p>
                <h1 class="mt-3 font-headline-lg text-headline-lg tracking-tight text-on-surface sm:text-headline-xl">
                    Devoluciones y garantías
                </h1>
                <p class="mt-4 max-w-2xl font-body-lg text-body-lg leading-relaxed text-on-surface-variant">
                    Si el producto no es lo que esperabas o falla, revisamos el caso y lo resolvemos con
                    cambio o devolución del dinero. Estas son las condiciones.
                </p>
            </header>

            @unless (config('politicas.confirmados_por_dueno'))
                <div class="mt-6 rounded-obsidian-lg border border-amber-500/25 bg-amber-500/10 px-4 py-3">
                    <p class="font-label-sm text-label-sm uppercase tracking-[0.18em] text-amber-400">
                        Plazos pendientes de confirmación
                    </p>
                    <p class="mt-1 font-body-sm text-body-sm leading-relaxed text-on-surface-variant">
                        Los plazos de esta página los fija la tienda y todavía no están confirmados por la
                        dirección. Si necesitás devolver un producto hoy, escribinos y lo resolvemos caso por caso.
                    </p>
                </div>
            @endunless

            <div class="mt-8 space-y-8">

                <section id="plazos">
                    <h2 class="font-headline-sm text-headline-sm text-on-surface">1. Plazos</h2>
                    <div class="mt-3 grid gap-3 sm:grid-cols-2">
                        <div class="rounded-obsidian-lg border border-outline-variant/30 bg-surface-container-low/40 p-4">
                            <p class="font-label-sm text-label-sm uppercase tracking-[0.18em] text-outline">Devolución</p>
                            <p class="mt-1 font-headline-sm text-headline-sm tabular-nums text-on-surface">{{ config('politicas.devolucion_dias') }} días</p>
                            <p class="mt-1 font-body-sm text-body-sm leading-relaxed text-on-surface-variant">
                                Desde la entrega, con el producto sin uso y en su envase original.
                            </p>
                        </div>
                        <div class="rounded-obsidian-lg border border-outline-variant/30 bg-surface-container-low/40 p-4">
                            <p class="font-label-sm text-label-sm uppercase tracking-[0.18em] text-outline">Garantía por falla</p>
                            <p class="mt-1 font-headline-sm text-headline-sm tabular-nums text-on-surface">{{ config('politicas.garantia_dias') }} días</p>
                            <p class="mt-1 font-body-sm text-body-sm leading-relaxed text-on-surface-variant">
                                Desde la entrega, por falla de fábrica. Después rige la garantía del fabricante.
                            </p>
                        </div>
                    </div>
                    <p class="mt-3 font-body-md text-body-md leading-relaxed text-on-surface-variant">
                        Los plazos se cuentan en días corridos desde la entrega registrada en el pedido.
                    </p>
                </section>

                <section id="condiciones">
                    <h2 class="font-headline-sm text-headline-sm text-on-surface">2. Condiciones del producto</h2>
                    <ul class="mt-2 space-y-2 font-body-md text-body-md leading-relaxed text-on-surface-variant">
                        <li class="flex gap-3">
                            <span class="mt-2 h-1.5 w-1.5 flex-shrink-0 rounded-full bg-primary"></span>
                            <span>El producto vuelve completo: equipo, accesorios, cables, manuales y embalaje original.</span>
                        </li>
                        <li class="flex gap-3">
                            <span class="mt-2 h-1.5 w-1.5 flex-shrink-0 rounded-full bg-primary"></span>
                            <span>Sin golpes, humedad ni signos de instalación defectuosa. Los componentes con pasta térmica aplicada o con disipador montado se revisan antes de aceptar el cambio.</span>
                        </li>
                        <li class="flex gap-3">
                            <span class="mt-2 h-1.5 w-1.5 flex-shrink-0 rounded-full bg-primary"></span>
                            <span>El número de serie del producto debe coincidir con el que figura en el pedido y en la caja.</span>
                        </li>
                    </ul>
                </section>

                <section id="series">
                    <h2 class="font-headline-sm text-headline-sm text-on-surface">3. Equipos con número de serie</h2>
                    <p class="mt-2 font-body-md text-body-md leading-relaxed text-on-surface-variant">
                        Los productos que manejan número de serie (placas, procesadores, memorias,
                        almacenamiento y periféricos) se registran al vender. La devolución pasa por
                        revisión técnica: verificamos que el número de serie sea el vendido, que no haya
                        daño físico y que la falla se reproduzca antes de autorizar el cambio o el reembolso.
                    </p>
                </section>

                <section id="solicitud">
                    <h2 class="font-headline-sm text-headline-sm text-on-surface">4. Cómo solicitar una devolución</h2>
                    <ol class="mt-2 space-y-2 font-body-md text-body-md leading-relaxed text-on-surface-variant">
                        <li class="flex gap-3">
                            <span class="font-label-md text-label-md tabular-nums text-outline">01</span>
                            <span>Escribinos respondiendo el correo de confirmación del pedido o abrí
                                <a href="{{ route('pedido.mi') }}" class="text-secondary underline-offset-2 hover:underline">Mi pedido</a>
                                con tu número de pedido.</span>
                        </li>
                        <li class="flex gap-3">
                            <span class="font-label-md text-label-md tabular-nums text-outline">02</span>
                            <span>Contanos qué pasó y adjuntá fotos del producto, del número de serie y del embalaje.</span>
                        </li>
                        <li class="flex gap-3">
                            <span class="font-label-md text-label-md tabular-nums text-outline">03</span>
                            <span>Te confirmamos si corresponde revisión en tienda o retiro, y coordinamos la entrega del equipo.</span>
                        </li>
                    </ol>
                </section>

                <section id="revision">
                    <h2 class="font-headline-sm text-headline-sm text-on-surface">5. Revisión técnica y resolución</h2>
                    <p class="mt-2 font-body-md text-body-md leading-relaxed text-on-surface-variant">
                        La revisión tarda hasta <span class="text-on-surface">{{ config('politicas.revision_dias_habiles') }} días hábiles</span> desde que
                        recibimos el producto. Según el resultado:
                    </p>
                    <ul class="mt-2 space-y-2 font-body-md text-body-md leading-relaxed text-on-surface-variant">
                        <li class="flex gap-3">
                            <span class="mt-2 h-1.5 w-1.5 flex-shrink-0 rounded-full bg-emerald-400"></span>
                            <span><span class="text-on-surface">Falla de fábrica:</span> cambio por una unidad igual o, si no hay stock, devolución del monto pagado.</span>
                        </li>
                        <li class="flex gap-3">
                            <span class="mt-2 h-1.5 w-1.5 flex-shrink-0 rounded-full bg-amber-400"></span>
                            <span><span class="text-on-surface">Devolución dentro de los {{ config('politicas.devolucion_dias') }} días:</span> reembolso del monto del producto; el costo de envío original no se devuelve salvo que la causa sea nuestra.</span>
                        </li>
                        <li class="flex gap-3">
                            <span class="mt-2 h-1.5 w-1.5 flex-shrink-0 rounded-full bg-error"></span>
                            <span><span class="text-on-surface">Daño por mal uso o instalación:</span> te informamos el diagnóstico y las opciones de reparación, sin obligación de reembolso.</span>
                        </li>
                    </ul>
                    <p class="mt-2 font-body-md text-body-md leading-relaxed text-on-surface-variant">
                        El reembolso se hace por el mismo medio en que pagaste (transferencia, QR o
                        efectivo en tienda) dentro de los <span class="text-on-surface">{{ config('politicas.reembolso_dias_habiles') }} días hábiles</span>
                        siguientes a la aprobación. Si el pago fue con cupón, el cupón no se reintegra.
                    </p>
                </section>

                <section id="excepciones">
                    <h2 class="font-headline-sm text-headline-sm text-on-surface">6. Excepciones</h2>
                    <p class="mt-2 font-body-md text-body-md leading-relaxed text-on-surface-variant">
                        No aceptamos devoluciones por cambio de opinión de productos abiertos que se
                        consumen con el uso (pasta térmica, licencias de software, suscripciones), de
                        productos pedidos a medida o por encargo, ni de artículos con daño físico causado
                        después de la entrega.
                    </p>
                </section>

                <section id="envio">
                    <h2 class="font-headline-sm text-headline-sm text-on-surface">7. Costo del envío de la devolución</h2>
                    <p class="mt-2 font-body-md text-body-md leading-relaxed text-on-surface-variant">
                        Si la devolución es por falla o por error nuestro, cubrimos el traslado. Si es por
                        cambio de opinión dentro del plazo, el traslado corre por tu cuenta o se puede
                        entregar en tienda sin costo.
                    </p>
                </section>

                <section id="garantia">
                    <h2 class="font-headline-sm text-headline-sm text-on-surface">8. Garantía del fabricante</h2>
                    <p class="mt-2 font-body-md text-body-md leading-relaxed text-on-surface-variant">
                        Pasado el plazo de {{ config('politicas.garantia_dias') }} días, la garantía la brinda el fabricante o su representante
                        según el producto. Te ayudamos con el trámite y con los datos de la compra, que
                        quedan en el pedido. Las condiciones comerciales están en los
                        <a href="{{ route('legal.terminos') }}" class="text-secondary underline-offset-2 hover:underline">términos y condiciones</a>.
                    </p>
                </section>

                @include('publico._contacto')
            </div>
        </article>
    </div>
@endsection
