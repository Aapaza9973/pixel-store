@extends('layouts.public')

@section('title', 'Términos y condiciones de compra')
@section('description', 'Cómo funciona comprar en Pixel Store: precios en bolivianos, stock real, entrega en La Paz, formas de pago, vencimiento de pedidos y comprobantes.')

@section('content')
    <div class="grid gap-10 lg:grid-cols-[16rem_minmax(0,1fr)]">
        @include('publico._nav-legal', ['actual' => 'terminos'])

        <article class="min-w-0">
            <header class="border-b border-outline-variant/20 pb-6">
                <p class="font-label-md text-label-md uppercase tracking-[0.16em] text-primary">// Legal</p>
                <h1 class="mt-3 font-headline-lg text-headline-lg tracking-tight text-on-surface sm:text-headline-xl">
                    Términos y condiciones de compra
                </h1>
                <p class="mt-4 max-w-2xl font-body-lg text-body-lg leading-relaxed text-on-surface-variant">
                    Estas condiciones rigen los pedidos hechos en la tienda en línea de Pixel Store,
                    en La Paz, Bolivia. Al confirmar un pedido las aceptás.
                </p>
            </header>

            <div class="mt-8 space-y-8">

                <section id="alcance">
                    <h2 class="font-headline-sm text-headline-sm text-on-surface">1. Quiénes somos y qué cubre este documento</h2>
                    <p class="mt-2 font-body-md text-body-md leading-relaxed text-on-surface-variant">
                        Pixel Store vende componentes, almacenamiento y periféricos en
                        {{ config('tienda.direccion') }}, {{ config('tienda.ciudad') }}.
                        Horario de atención: {{ config('tienda.horario') }}.
                        Este documento cubre las compras hechas en esta tienda en línea, que no requiere
                        crear una cuenta: el pedido se identifica con un número y un enlace que llegan al
                        correo que indicás.
                    </p>
                    <p class="mt-2 font-body-md text-body-md leading-relaxed text-on-surface-variant">
                        La compra presencial en tienda se rige por las condiciones que se informan en el
                        mostrador. Las condiciones de devolución están en la
                        <a href="{{ route('legal.devoluciones') }}" class="text-secondary underline-offset-2 hover:underline">política de devoluciones y garantías</a>.
                    </p>
                </section>

                <section id="precios">
                    <h2 class="font-headline-sm text-headline-sm text-on-surface">2. Precios, moneda e impuestos</h2>
                    <p class="mt-2 font-body-md text-body-md leading-relaxed text-on-surface-variant">
                        Todos los precios se expresan en bolivianos (Bs) y son los que muestra la ficha del
                        producto al momento de confirmar el pedido. El total que ves en el checkout incluye
                        el costo de envío cuando elegís delivery; si elegís retiro en tienda, el envío es Bs 0.
                    </p>
                    <p class="mt-2 font-body-md text-body-md leading-relaxed text-on-surface-variant">
                        Si un producto aparece con un precio evidentemente equivocado, nos comunicamos con
                        vos antes de despachar y podés cancelar el pedido sin costo.
                    </p>
                </section>

                <section id="pedidos">
                    <h2 class="font-headline-sm text-headline-sm text-on-surface">3. Stock y confirmación del pedido</h2>
                    <p class="mt-2 font-body-md text-body-md leading-relaxed text-on-surface-variant">
                        El stock que muestra el catálogo es el de la tienda y se reserva al confirmar el
                        pedido. Si otro canal agota la última unidad en ese mismo momento, te avisamos y
                        cancelamos el pedido sin cobro.
                    </p>
                    <p class="mt-2 font-body-md text-body-md leading-relaxed text-on-surface-variant">
                        El pedido queda <span class="text-on-surface">Pendiente</span> hasta que se acredita
                        el pago. La confirmación por correo indica que recibimos el pedido, no que el pago
                        esté aprobado.
                    </p>
                </section>

                <section id="entrega">
                    <h2 class="font-headline-sm text-headline-sm text-on-surface">4. Entrega</h2>
                    <ul class="mt-2 space-y-2 font-body-md text-body-md leading-relaxed text-on-surface-variant">
                        <li class="flex gap-3">
                            <span class="mt-2 h-1.5 w-1.5 flex-shrink-0 rounded-full bg-primary"></span>
                            <span><span class="text-on-surface">Retiro en tienda:</span> sin costo, en La Paz, con el número de pedido.</span>
                        </li>
                        <li class="flex gap-3">
                            <span class="mt-2 h-1.5 w-1.5 flex-shrink-0 rounded-full bg-primary"></span>
                            <span><span class="text-on-surface">Delivery:</span> se cobra la tarifa vigente según la zona de la dirección que indiques. El costo se muestra antes de confirmar.</span>
                        </li>
                    </ul>
                    <p class="mt-2 font-body-md text-body-md leading-relaxed text-on-surface-variant">
                        Coordinamos el día y la franja horaria por el correo o el teléfono del pedido. Los
                        plazos dependen de la disponibilidad del producto y de la zona de entrega.
                    </p>
                </section>

                <section id="pago">
                    <h2 class="font-headline-sm text-headline-sm text-on-surface">5. Formas de pago</h2>
                    <p class="mt-2 font-body-md text-body-md leading-relaxed text-on-surface-variant">
                        Aceptamos los medios que se muestran en la página de pago del pedido: checkout del
                        proveedor de cobro en línea (QR o enlace) y transferencia bancaria con comprobante.
                    </p>
                    <p class="mt-2 font-body-md text-body-md leading-relaxed text-on-surface-variant">
                        Un pago se considera acreditado únicamente cuando lo confirma el proveedor de cobro
                        o cuando el equipo revisa y aprueba el comprobante de transferencia desde el panel.
                        Volver desde el checkout del banco no acredita el pago por sí solo: si el banco
                        confirma y la confirmación automática no llega, el pedido queda marcado para
                        revisión manual y te contactamos.
                    </p>
                </section>

                <section id="vencimiento">
                    <h2 class="font-headline-sm text-headline-sm text-on-surface">6. Vencimiento y cancelación del pedido</h2>
                    <p class="mt-2 font-body-md text-body-md leading-relaxed text-on-surface-variant">
                        Los pedidos no pagados vencen a las <span class="text-on-surface">24 horas</span> de
                        creados: el stock reservado vuelve a la tienda y el pedido se cancela. Te enviamos un
                        recordatorio antes del vencimiento.
                    </p>
                    <p class="mt-2 font-body-md text-body-md leading-relaxed text-on-surface-variant">
                        Podés cancelar un pedido pendiente desde el enlace de tu correo o desde
                        <a href="{{ route('pedido.mi') }}" class="text-secondary underline-offset-2 hover:underline">Mi pedido</a>.
                        Un pedido ya pagado se devuelve según la
                        <a href="{{ route('legal.devoluciones') }}" class="text-secondary underline-offset-2 hover:underline">política de devoluciones</a>,
                        dentro de los {{ config('politicas.devolucion_dias') }} días de la entrega.
                    </p>
                </section>

                <section id="comprobante">
                    <h2 class="font-headline-sm text-headline-sm text-on-surface">7. Comprobante de la compra</h2>
                    <div class="mt-2 rounded-obsidian-lg border border-amber-500/25 bg-amber-500/10 px-4 py-3">
                        <p class="font-label-sm text-label-sm uppercase tracking-[0.18em] text-amber-400">
                            Facturación en modo simulación
                        </p>
                        <p class="mt-1 font-body-sm text-body-sm leading-relaxed text-on-surface-variant">
                            Mientras la tienda no tenga habilitado un proveedor autorizado del Servicio de
                            Impuestos Nacionales (SIN), el sistema emite un <span class="text-on-surface">comprobante interno de venta</span>.
                            Ese comprobante no es una factura fiscal y no debe presentarse como tal.
                        </p>
                    </div>
                    <p class="mt-2 font-body-md text-body-md leading-relaxed text-on-surface-variant">
                        Cuando la facturación electrónica esté habilitada, la factura se emite con los datos
                        que indiques en el pedido (nombre y NIT/CI).
                    </p>
                </section>

                <section id="responsabilidad">
                    <h2 class="font-headline-sm text-headline-sm text-on-surface">8. Uso del sitio</h2>
                    <p class="mt-2 font-body-md text-body-md leading-relaxed text-on-surface-variant">
                        La información técnica de las fichas (especificaciones, compatibilidad, capacidad)
                        proviene de los fabricantes y puede cambiar sin aviso. Ante una duda de
                        compatibilidad, consultanos antes de comprar: es más barato que devolver.
                    </p>
                    <p class="mt-2 font-body-md text-body-md leading-relaxed text-on-surface-variant">
                        Nos reservamos el derecho de rechazar pedidos con datos falsos, intentos de fraude o
                        abuso de promociones.
                    </p>
                </section>

                <section id="cambios">
                    <h2 class="font-headline-sm text-headline-sm text-on-surface">9. Cambios en estas condiciones</h2>
                    <p class="mt-2 font-body-md text-body-md leading-relaxed text-on-surface-variant">
                        Podemos actualizar estas condiciones; la versión vigente es la publicada en esta
                        página al momento de tu compra. El tratamiento de tus datos está descrito en la
                        <a href="{{ route('legal.privacidad') }}" class="text-secondary underline-offset-2 hover:underline">política de privacidad</a>.
                    </p>
                </section>

                @include('publico._contacto')
            </div>
        </article>
    </div>
@endsection
