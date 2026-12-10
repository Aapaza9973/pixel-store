<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <title>Cotización {{ $cotizacion->numero }} lista para pagar — Pixel Store</title>
</head>
<body style="margin:0;padding:24px;background:#0b1120;font-family:Arial,Helvetica,sans-serif;color:#e2e8f0;">
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:560px;margin:0 auto;background:#111827;border:1px solid #1f2937;border-radius:12px;">
        <tr>
            <td style="padding:24px 24px 8px;">
                <p style="margin:0;font-size:11px;letter-spacing:2px;text-transform:uppercase;color:#94a3b8;">Pixel Store</p>
                <h1 style="margin:8px 0 0;font-size:22px;color:#f8fafc;">Tu cotización está lista para pagar</h1>
                <p style="margin:6px 0 0;font-size:13px;color:#94a3b8;">
                    Cotización {{ $cotizacion->numero }} · pedido #{{ $numero }}
                </p>
            </td>
        </tr>

        <tr>
            <td style="padding:8px 24px 0;font-size:14px;line-height:1.6;color:#cbd5e1;">
                <p style="margin:0 0 12px;">Hola {{ $cotizacion->nombre_cliente }},</p>
                <p style="margin:0 0 12px;">
                    Preparamos el pedido de tu cotización aprobada. Ya podés pagarlo en línea.
                </p>
                <p style="margin:0 0 16px;">
                    Total a pagar:
                    <strong style="color:#f8fafc;">{{ \App\Support\Dinero::formatear((float) $cotizacion->total) }}</strong>
                    @if ((float) $cotizacion->descuento > 0)
                        <span style="display:block;font-size:12px;color:#94a3b8;">
                            Incluye un descuento de {{ \App\Support\Dinero::formatear((float) $cotizacion->descuento) }}.
                        </span>
                    @endif
                </p>
            </td>
        </tr>

        <tr>
            <td style="padding:0 24px 24px;">
                <a href="{{ $enlacePago }}"
                   style="display:inline-block;padding:12px 20px;border-radius:8px;background:#2563eb;color:#ffffff;font-size:14px;font-weight:bold;text-decoration:none;">
                    Pagar ahora
                </a>
                <p style="margin:12px 0 0;font-size:12px;line-height:1.6;color:#94a3b8;">
                    Ese enlace es solo para este pedido. No necesitás cuenta para pagar.
                </p>
            </td>
        </tr>

        @if (! empty($enlaceHoja))
            <tr>
                <td style="padding:0 24px 24px;font-size:13px;line-height:1.6;color:#cbd5e1;">
                    <p style="margin:0;">
                        También podés
                        <a href="{{ $enlaceHoja }}" style="color:#a4c9ff;">ver tu hoja aprobada</a>,
                        descargarla o imprimirla.
                    </p>
                </td>
            </tr>
        @endif

        <tr>
            <td style="padding:24px;font-size:12px;line-height:1.6;color:#64748b;border-top:1px solid #1f2937;">
                <p style="margin:0;">Si tenés dudas, respondé este correo con tu número de pedido.</p>
            </td>
        </tr>
    </table>
</body>
</html>
