@php
    // Comprobante de pago del pedido web, adjunto al correo de "pago confirmado".
    // CSS plano y tablas: dompdf no entiende Tailwind ni flex.
    $logo = $logo ?? public_path('images/logo/pixel-logo-horizontal.png');
    $subtotal = $venta->detalles->sum(fn ($detalle) => $detalle->subtotal());
    $entrega = $venta->tipo_entrega === 'delivery' ? 'Delivery' : 'Retiro en tienda';
@endphp

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <title>Comprobante {{ $numero }} — Pixel Store</title>

    <style>
        @page {
            size: A4;
            margin: 16mm;
        }

        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            color: #111;
            background: #fff;
            font-family: "DejaVu Sans", "Segoe UI", Arial, sans-serif;
            font-size: 11px;
            line-height: 1.45;
        }

        .cabecera,
        .datos,
        .items,
        .totales {
            width: 100%;
            border-collapse: collapse;
        }

        .cabecera td {
            padding: 0 0 12px;
            vertical-align: top;
        }

        .cabecera {
            border-bottom: 1px solid #cfcfcf;
        }

        .logo {
            width: 46mm;
            height: auto;
        }

        .doc {
            text-align: right;
        }

        .rotulo {
            margin: 0 0 4px;
            font-size: 9px;
            letter-spacing: .18em;
            text-transform: uppercase;
            color: #777;
        }

        .numero {
            margin: 2px 0 0;
            font-size: 20px;
            font-weight: 700;
            color: #2563eb;
        }

        .datos {
            border-bottom: 1px solid #cfcfcf;
        }

        .datos td {
            width: 50%;
            padding: 14px 0;
            vertical-align: top;
        }

        .datos p {
            margin: 0;
        }

        .datos .suave {
            margin-top: 2px;
            color: #555;
        }

        .items {
            margin-top: 14px;
        }

        .items thead th {
            padding: 7px 8px;
            background: #f2f2f2;
            color: #555;
            font-size: 9px;
            font-weight: 600;
            letter-spacing: .08em;
            text-transform: uppercase;
            text-align: left;
        }

        .items tbody td {
            padding: 8px;
            border-bottom: 1px solid #e6e6e6;
            vertical-align: top;
        }

        .items .num {
            text-align: right;
        }

        .items .centro {
            text-align: center;
        }

        .totales-envoltura {
            width: 100%;
            margin-top: 10px;
            border-collapse: collapse;
        }

        .totales {
            width: 70mm;
            font-size: 12px;
        }

        .totales td {
            padding: 4px 0;
        }

        .totales .etiqueta {
            color: #555;
        }

        .totales .valor {
            text-align: right;
        }

        .totales .total td {
            padding-top: 8px;
            border-top: 1px solid #888;
            font-size: 14px;
            font-weight: 700;
        }

        .pagos {
            margin-top: 14px;
            font-size: 11px;
        }

        .pagos p {
            margin: 0;
        }

        .pie {
            margin-top: 24px;
            padding-top: 10px;
            border-top: 1px solid #cfcfcf;
            color: #666;
            font-size: 9px;
            line-height: 1.6;
        }

        .pie p {
            margin: 0;
        }

        .pie .fuerte {
            color: #333;
            font-weight: 600;
        }
    </style>
</head>
<body>

    <table class="cabecera">
        <tr>
            <td>
                <img class="logo" src="{{ $logo }}" alt="Pixel Store">
                <p class="rotulo">Todo el mundo tecnológico, pixel a pixel</p>
            </td>
            <td class="doc">
                <p class="rotulo">Comprobante de pago</p>
                <p class="numero">{{ $numero }}</p>
                <p class="rotulo">{{ $venta->fecha->format('d/m/Y H:i') }}</p>
            </td>
        </tr>
    </table>

    <table class="datos">
        <tr>
            <td>
                <p class="rotulo">Cliente</p>
                <p><strong>{{ $venta->cliente?->nombre ?? 'Consumidor final' }}</strong></p>
                @if ($venta->cliente?->nit_ci)
                    <p class="suave">NIT/CI: {{ $venta->cliente->nit_ci }}</p>
                @endif
                @if ($venta->cliente?->telefono)
                    <p class="suave">Tel.: {{ $venta->cliente->telefono }}</p>
                @endif
                @if ($venta->cliente?->email)
                    <p class="suave">{{ $venta->cliente->email }}</p>
                @endif
            </td>
            <td>
                <p class="rotulo">Pedido</p>
                <p>Estado: {{ $venta->estado }}</p>
                <p class="suave">Entrega: {{ $entrega }}</p>
                <p class="suave">Precios en bolivianos (Bs)</p>
            </td>
        </tr>
    </table>

    <table class="items">
        <colgroup>
            <col>
            <col style="width:16mm">
            <col style="width:26mm">
            <col style="width:28mm">
        </colgroup>
        <thead>
            <tr>
                <th>Producto</th>
                <th class="centro">Cant.</th>
                <th class="num">P. unitario</th>
                <th class="num">Subtotal</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($venta->detalles as $detalle)
                <tr>
                    <td>{{ $detalle->producto?->nombre ?? 'Producto #'.$detalle->producto_id }}</td>
                    <td class="centro">{{ $detalle->cantidad }}</td>
                    <td class="num">{{ \App\Support\Dinero::formatear((float) $detalle->precio_unitario) }}</td>
                    <td class="num">{{ \App\Support\Dinero::formatear($detalle->subtotal()) }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <table class="totales-envoltura">
        <tr>
            <td></td>
            <td style="width:70mm">
                <table class="totales">
                    <tr>
                        <td class="etiqueta">Subtotal</td>
                        <td class="valor">{{ \App\Support\Dinero::formatear((float) $subtotal) }}</td>
                    </tr>
                    @if ((float) $venta->descuento_cupon > 0)
                        <tr>
                            <td class="etiqueta">Cupón{{ $venta->cupon ? ' ('.$venta->cupon->codigo.')' : '' }}</td>
                            <td class="valor">− {{ \App\Support\Dinero::formatear((float) $venta->descuento_cupon) }}</td>
                        </tr>
                    @elseif ((float) $venta->descuento > 0)
                        <tr>
                            <td class="etiqueta">Descuento</td>
                            <td class="valor">− {{ \App\Support\Dinero::formatear((float) $venta->descuento) }}</td>
                        </tr>
                    @endif
                    @if ((float) $venta->costo_envio > 0)
                        <tr>
                            <td class="etiqueta">Envío</td>
                            <td class="valor">{{ \App\Support\Dinero::formatear((float) $venta->costo_envio) }}</td>
                        </tr>
                    @endif
                    <tr class="total">
                        <td class="etiqueta">TOTAL</td>
                        <td class="valor">{{ \App\Support\Dinero::formatear((float) $venta->total) }}</td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>

    <div class="pagos">
        <p class="rotulo">Pago</p>
        @forelse ($venta->pagos as $pago)
            <p>
                {{ $pago->metodo }}
                @if ($pago->referencia)
                    · {{ $pago->referencia }}
                @endif
                · {{ \App\Support\Dinero::formatear((float) $pago->monto) }}
            </p>
        @empty
            <p>Pago confirmado.</p>
        @endforelse
    </div>

    <footer class="pie">
        <p class="fuerte">Pixel Store · {{ config('tienda.direccion') }} · {{ config('tienda.ciudad') }}</p>
        <p>
            Atención de {{ config('tienda.horario') }} · WhatsApp {{ config('tienda.whatsapp') }} ·
            {{ config('tienda.email') }}
        </p>
        <p>
            Comprobante interno de Pixel Store. No reemplaza una factura fiscal.
            Generado el {{ now()->format('d/m/Y H:i') }}.
        </p>
    </footer>
</body>
</html>
