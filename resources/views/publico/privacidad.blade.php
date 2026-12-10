@extends('layouts.public')

@section('title', 'Política de privacidad')
@section('description', 'Qué datos pide Pixel Store al comprar, para qué los usa, cuánto los conserva y cómo pedir acceso, corrección o eliminación.')

@section('content')
    <div class="grid gap-10 lg:grid-cols-[16rem_minmax(0,1fr)]">
        @include('publico._nav-legal', ['actual' => 'privacidad'])

        <article class="min-w-0">
            <header class="border-b border-outline-variant/20 pb-6">
                <p class="font-label-md text-label-md uppercase tracking-[0.16em] text-primary">// Legal</p>
                <h1 class="mt-3 font-headline-lg text-headline-lg tracking-tight text-on-surface sm:text-headline-xl">
                    Política de privacidad
                </h1>
                <p class="mt-4 max-w-2xl font-body-lg text-body-lg leading-relaxed text-on-surface-variant">
                    Pedimos solo los datos necesarios para preparar, cobrar y entregar tu pedido.
                    Acá está qué guardamos, dónde y por cuánto tiempo.
                </p>
            </header>

            <div class="mt-8 space-y-8">

                <section id="responsable">
                    <h2 class="font-headline-sm text-headline-sm text-on-surface">1. Responsable del tratamiento</h2>
                    <p class="mt-2 font-body-md text-body-md leading-relaxed text-on-surface-variant">
                        Pixel Store, con tienda en {{ config('tienda.direccion') }},
                        {{ config('tienda.ciudad') }}, es responsable de los datos personales que se
                        recolectan en esta tienda en línea. Horario de atención:
                        {{ config('tienda.horario') }}.
                    </p>
                </section>

                <section id="datos">
                    <h2 class="font-headline-sm text-headline-sm text-on-surface">2. Qué datos recopilamos</h2>
                    <ul class="mt-2 space-y-2 font-body-md text-body-md leading-relaxed text-on-surface-variant">
                        <li class="flex gap-3">
                            <span class="mt-2 h-1.5 w-1.5 flex-shrink-0 rounded-full bg-primary"></span>
                            <span><span class="text-on-surface">Datos del pedido:</span> nombre, NIT/CI cuando corresponde factura, teléfono, correo, tipo de entrega y dirección si elegís delivery.</span>
                        </li>
                        <li class="flex gap-3">
                            <span class="mt-2 h-1.5 w-1.5 flex-shrink-0 rounded-full bg-primary"></span>
                            <span><span class="text-on-surface">Datos de la compra:</span> productos, cantidades, montos, cupones aplicados, método de pago y la referencia del proveedor de cobro.</span>
                        </li>
                        <li class="flex gap-3">
                            <span class="mt-2 h-1.5 w-1.5 flex-shrink-0 rounded-full bg-primary"></span>
                            <span><span class="text-on-surface">Comprobantes:</span> la imagen o PDF que subís como comprobante de transferencia.</span>
                        </li>
                        <li class="flex gap-3">
                            <span class="mt-2 h-1.5 w-1.5 flex-shrink-0 rounded-full bg-primary"></span>
                            <span><span class="text-on-surface">Datos en tu navegador:</span> el carrito, tus favoritos y el número y token de tus pedidos se guardan en el almacenamiento local (<span class="font-mono text-body-sm">localStorage</span>) para que puedas volver a verlos. Ese token es la credencial de acceso a tu pedido.</span>
                        </li>
                    </ul>
                    <p class="mt-2 font-body-md text-body-md leading-relaxed text-on-surface-variant">
                        No pedimos contraseñas ni datos de tarjeta: el cobro en línea se completa en el
                        entorno del proveedor de pago, no en este sitio.
                    </p>
                </section>

                <section id="finalidad">
                    <h2 class="font-headline-sm text-headline-sm text-on-surface">3. Para qué los usamos</h2>
                    <ul class="mt-2 space-y-2 font-body-md text-body-md leading-relaxed text-on-surface-variant">
                        <li class="flex gap-3">
                            <span class="mt-2 h-1.5 w-1.5 flex-shrink-0 rounded-full bg-primary"></span>
                            <span>Preparar, cobrar y entregar el pedido, y avisarte de su estado (confirmación, pago aprobado o rechazado, recordatorio de vencimiento, cancelación).</span>
                        </li>
                        <li class="flex gap-3">
                            <span class="mt-2 h-1.5 w-1.5 flex-shrink-0 rounded-full bg-primary"></span>
                            <span>Atender posventa, devoluciones y garantías, con el historial de la compra.</span>
                        </li>
                        <li class="flex gap-3">
                            <span class="mt-2 h-1.5 w-1.5 flex-shrink-0 rounded-full bg-primary"></span>
                            <span>Cumplir obligaciones contables y de facturación cuando la factura esté habilitada.</span>
                        </li>
                        <li class="flex gap-3">
                            <span class="mt-2 h-1.5 w-1.5 flex-shrink-0 rounded-full bg-primary"></span>
                            <span>Prevenir fraude y usos abusivos de promociones.</span>
                        </li>
                    </ul>
                </section>

                <section id="compartir">
                    <h2 class="font-headline-sm text-headline-sm text-on-surface">4. Con quién se comparten</h2>
                    <p class="mt-2 font-body-md text-body-md leading-relaxed text-on-surface-variant">
                        Los datos se comparten solo con quien hace falta para completar la compra: el
                        proveedor de cobro (monto y referencia del pedido), el servicio de mensajería cuando
                        elegís delivery y el proveedor de correo que envía las notificaciones. Los
                        comprobantes de transferencia se guardan en almacenamiento privado y solo los ve el
                        personal autorizado.
                    </p>
                    <p class="mt-2 font-body-md text-body-md leading-relaxed text-on-surface-variant">
                        No vendemos ni alquilamos datos personales a terceros.
                    </p>
                </section>

                <section id="cookies">
                    <h2 class="font-headline-sm text-headline-sm text-on-surface">5. Cookies y medición</h2>
                    <p class="mt-2 font-body-md text-body-md leading-relaxed text-on-surface-variant">
                        Hoy la tienda no instala cookies de publicidad ni de analítica de terceros. Usamos
                        almacenamiento local propio para el carrito, los favoritos y el acceso a tus pedidos.
                        Si más adelante incorporamos una herramienta de medición, esta página se actualiza
                        antes de activarla y se informa qué se mide y qué se puede rechazar.
                    </p>
                </section>

                <section id="conservacion">
                    <h2 class="font-headline-sm text-headline-sm text-on-surface">6. Cuánto tiempo los conservamos</h2>
                    <p class="mt-2 font-body-md text-body-md leading-relaxed text-on-surface-variant">
                        Mientras dure la relación comercial y el plazo que exige la normativa contable para
                        respaldar la venta. Los comprobantes se conservan junto con el pedido al que
                        pertenecen. Podés pedir la eliminación de los datos que no estemos obligados a
                        conservar.
                    </p>
                </section>

                <section id="derechos">
                    <h2 class="font-headline-sm text-headline-sm text-on-surface">7. Tus derechos</h2>
                    <p class="mt-2 font-body-md text-body-md leading-relaxed text-on-surface-variant">
                        Podés pedir acceso a los datos que tenemos de vos, su corrección, la eliminación de
                        los que no sean necesarios para la compra y la oposición a usos que no sean los
                        descriptos acá. Escribinos respondiendo el correo de confirmación de tu pedido o
                        desde el enlace del pedido; te respondemos con la misma vía.
                    </p>
                </section>

                <section id="seguridad">
                    <h2 class="font-headline-sm text-headline-sm text-on-surface">8. Seguridad</h2>
                    <p class="mt-2 font-body-md text-body-md leading-relaxed text-on-surface-variant">
                        El sitio se sirve por HTTPS. El acceso de tu pedido exige un token largo que no se
                        puede adivinar, los comprobantes viven en un disco privado y el panel está restringido
                        a personal con permiso, con registro de auditoría de las acciones sensibles.
                    </p>
                </section>

                <section id="cambios">
                    <h2 class="font-headline-sm text-headline-sm text-on-surface">9. Cambios en esta política</h2>
                    <p class="mt-2 font-body-md text-body-md leading-relaxed text-on-surface-variant">
                        Si cambia el tratamiento de datos, actualizamos esta página y la fecha de la barra
                        lateral. Las condiciones comerciales están en los
                        <a href="{{ route('legal.terminos') }}" class="text-secondary underline-offset-2 hover:underline">términos y condiciones</a>.
                    </p>
                </section>

                @include('publico._contacto')
            </div>
        </article>
    </div>
@endsection
