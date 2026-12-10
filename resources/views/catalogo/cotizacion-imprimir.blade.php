@php
    // Una sola hoja para el PDF y para imprimir desde el navegador.
    // Sin Tailwind: dompdf no lo entiende y el papel no necesita el sistema
    // de diseño del sitio. Por eso usa tablas y CSS plano.
    $pdf = $pdf ?? false;
    $logo = $logo ?? asset('images/logo/pixel-logo-horizontal.png');

    $venta = $cotizacion->venta;
    $enlacePago = $venta && $venta->estado === 'Pendiente' && $venta->token_confirmacion
        ? route('pedido.pagar.form', ['venta' => $venta->id, 'token' => $venta->token_confirmacion])
        : null;
@endphp

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>Cotización {{ $cotizacion->numero }} — Pixel Store</title>

    <link rel="icon" type="image/png" href="{{ asset('images/logo/pixel-icon-sm.png') }}">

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
            background: #0b0d12;
            color: #111;
            font-family: "DejaVu Sans", "Segoe UI", Arial, sans-serif;
            font-size: 12px;
            line-height: 1.45;
        }

        /* ===== Herramientas de pantalla: nunca salen en papel ===== */
        .marco {
            padding: 28px 16px 48px;
        }

        .barra {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            width: 210mm;
            max-width: 100%;
            margin: 0 auto 14px;
        }

        .barra a,
        .barra button {
            font: inherit;
            text-decoration: none;
            border-radius: 8px;
            padding: 8px 14px;
            cursor: pointer;
        }

        .volver {
            color: #c9ccd4;
            background: #14171e;
            border: 1px solid #2a2f3a;
        }

        .secundario {
            color: #c9ccd4;
            background: transparent;
            border: 1px solid #2a2f3a;
        }

        .principal {
            color: #fff;
            background: #2563eb;
            border: 1px solid #2563eb;
        }

        /* ===== La hoja ===== */
        .hoja {
            width: 210mm;
            max-width: 100%;
            margin: 0 auto;
            padding: 16mm;
            background: #fff;
            border-radius: 10px;
            box-shadow: 0 24px 60px rgba(0, 0, 0, .45);
        }

        .cabecera,
        .datos,
        .items,
        .totales-envoltura {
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

        .lema {
            margin: 6px 0 0;
            font-size: 9px;
            letter-spacing: .18em;
            text-transform: uppercase;
            color: #777;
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

        .estado {
            display: inline-block;
            margin-top: 6px;
            padding: 2px 8px;
            border: 1px solid #999;
            font-size: 9px;
            letter-spacing: .14em;
            text-transform: uppercase;
            color: #444;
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
            font-size: 11px;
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
            margin-top: 10px;
        }

        .totales {
            width: 70mm;
            border-collapse: collapse;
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

        .notas,
        .siguiente {
            margin-top: 14px;
            break-inside: avoid;
        }

        .notas p {
            margin: 0;
            color: #444;
            white-space: pre-line;
        }

        .siguiente {
            padding: 10px 14px;
            border: 1px solid #cfcfcf;
            background: #f7f7f7;
            font-size: 11px;
        }

        .siguiente p {
            margin: 0;
        }

        .siguiente .enlace {
            margin-top: 4px;
            color: #2563eb;
            word-break: break-all;
        }

        .siguiente .nota {
            margin-top: 4px;
            color: #555;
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

        /* ===== PDF (dompdf): hoja limpia, sin marco ni sombra ===== */
        .fondo-paper {
            background: #fff;
        }

        .sin-marco {
            padding: 0;
        }

        .sin-marco .hoja {
            width: auto;
            padding: 0;
            border-radius: 0;
            box-shadow: none;
        }

        /* ===== Papel: el navegador ya pone los márgenes de la página ===== */
        @media print {
            body {
                background: #fff;
            }

            .marco,
            .sin-marco {
                padding: 0;
            }

            .barra {
                display: none;
            }

            .hoja {
                width: auto;
                max-width: none;
                padding: 0;
                border-radius: 0;
                box-shadow: none;
            }

            tr,
            .notas,
            .siguiente {
                break-inside: avoid;
            }
        }
    </style>
</head>
<body class="{{ $pdf ? 'fondo-paper' : '' }}">
<div class="marco {{ $pdf ? 'sin-marco' : '' }}">

    @unless ($pdf)
        <div class="barra">
            <a class="volver" href="{{ route('cotizacion.show', ['cotizacion' => $cotizacion->id, 'token' => $token]) }}">
                ← Volver a mi cotización
            </a>

            <span>
                @if ($cotizacion->puedeDescargarPdf())
                    <a class="secundario" href="{{ route('cotizacion.pdf', ['cotizacion' => $cotizacion->id, 'token' => $token]) }}">Descargar PDF</a>
                @endif
                <button type="button" class="principal" onclick="window.print()">Imprimir</button>
            </span>
        </div>
    @endunless

    <article class="hoja">

        {{-- Cabecera: marca y datos del documento. --}}
        <table class="cabecera">
            <tr>
                <td>
                    <img class="logo" src="{{ $logo }}" alt="Pixel Store">
                    <p class="lema">Todo el mundo tecnológico, pixel a pixel</p>
                </td>
                <td class="doc">
                    <p class="rotulo">Cotización</p>
                    <p class="numero">{{ $cotizacion->numero }}</p>
                    <span class="estado">{{ $cotizacion->etiquetaEstadoCliente() }}</span>
                </td>
            </tr>
        </table>

        {{-- Cliente y fechas. --}}
        <table class="datos">
            <tr>
                <td>
                    <p class="rotulo">Cliente</p>
                    <p><strong>{{ $cotizacion->nombre_cliente }}</strong></p>
                    @if ($cotizacion->nit_ci)
                        <p class="suave">NIT/CI: {{ $cotizacion->nit_ci }}</p>
                    @endif
                    @if ($cotizacion->telefono)
                        <p class="suave">Tel.: {{ $cotizacion->telefono }}</p>
                    @endif
                    @if ($cotizacion->email)
                        <p class="suave">{{ $cotizacion->email }}</p>
                    @endif
                </td>
                <td>
                    <p class="rotulo">Fechas</p>
                    <p>Emitida: {{ $cotizacion->fecha_emision->format('d/m/Y') }}</p>
                    <p class="suave">Válida hasta: {{ $cotizacion->fecha_vencimiento->format('d/m/Y') }}</p>
                    @if ($cotizacion->aprobada_at)
                        <p class="suave">Aprobada: {{ $cotizacion->aprobada_at->format('d/m/Y') }}</p>
                    @endif
                    <p class="suave">Precios en bolivianos (Bs)</p>
                </td>
            </tr>
        </table>

        {{-- Detalle de ítems. --}}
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
                @foreach ($cotizacion->items as $item)
                    <tr>
                        <td>{{ $item->nombre }}</td>
                        <td class="centro">{{ $item->cantidad }}</td>
                        <td class="num">{{ \App\Support\Dinero::formatear((float) $item->precio_unitario) }}</td>
                        <td class="num">{{ \App\Support\Dinero::formatear($item->subtotal()) }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>

        {{-- Totales a la derecha. --}}
        <table class="totales-envoltura">
            <tr>
                <td></td>
                <td style="width:70mm">
                    <table class="totales">
                        @if ((float) $cotizacion->descuento > 0)
                            <tr>
                                <td class="etiqueta">Subtotal</td>
                                <td class="valor">{{ \App\Support\Dinero::formatear((float) $cotizacion->subtotal) }}</td>
                            </tr>
                            <tr>
                                <td class="etiqueta">Descuento</td>
                                <td class="valor">− {{ \App\Support\Dinero::formatear((float) $cotizacion->descuento) }}</td>
                            </tr>
                        @endif
                        <tr class="total">
                            <td class="etiqueta">TOTAL</td>
                            <td class="valor">{{ \App\Support\Dinero::formatear($cotizacion->total) }}</td>
                        </tr>
                    </table>
                </td>
            </tr>
        </table>

        @if ($cotizacion->notas)
            <div class="notas">
                <p class="rotulo">Comentarios</p>
                <p>{{ $cotizacion->notas }}</p>
            </div>
        @endif

        {{-- Qué sigue: el mismo texto que ve el cliente en la hoja pública. --}}
        <div class="siguiente">
            <p class="rotulo">Qué sigue</p>
            <p>{{ $cotizacion->mensajeCliente() }}</p>

            @if ($enlacePago)
                <p class="enlace">{{ $enlacePago }}</p>
            @elseif (! $cotizacion->estaAprobada() && $cotizacion->estado === 'Vigente')
                <p class="nota">Los precios son referenciales hasta que ventas confirme stock y entrega.</p>
            @endif
        </div>

        <footer class="pie">
            <p class="fuerte">Pixel Store · {{ config('tienda.direccion') }} · {{ config('tienda.ciudad') }}</p>
            <p>
                Atención de {{ config('tienda.horario') }} · WhatsApp {{ config('tienda.whatsapp') }} ·
                {{ config('tienda.email') }}
            </p>
            <p>
                Cotización {{ $cotizacion->numero }} · válida {{ $cotizacion->validez_dias }} días desde la emisión.
                Los precios pueden cambiar después de esa fecha.
            </p>
        </footer>
    </article>
</div>
</body>
</html>
