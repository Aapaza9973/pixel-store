<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <title>Pago confirmado — Pixel Store</title>
</head>
<body style="margin:0;padding:24px;background:#0b1120;font-family:Arial,Helvetica,sans-serif;color:#e2e8f0;">
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:560px;margin:0 auto;background:#111827;border:1px solid #1f2937;border-radius:12px;">
        <tr>
            <td style="padding:24px 24px 8px;">
                <p style="margin:0;font-size:11px;letter-spacing:2px;text-transform:uppercase;color:#94a3b8;">Pixel Store</p>
                <h1 style="margin:8px 0 0;font-size:22px;color:#f8fafc;">Pago confirmado</h1>
            </td>
        </tr>
        <tr>
            <td style="padding:8px 24px 24px;font-size:14px;line-height:1.6;color:#cbd5e1;">
                <p style="margin:0 0 12px;">Hola {{ $venta->cliente?->nombre ?? 'gracias por tu compra' }},</p>
                <p style="margin:0 0 12px;">
                    Validamos el pago del pedido <strong style="color:#f8fafc;">#{{ $numero }}</strong>
                    por <strong style="color:#f8fafc;">{{ \App\Support\Dinero::formatear((float) $venta->total) }}</strong>.
                    Ya está en preparación.
                </p>

                <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="margin:0 0 12px;border-collapse:collapse;font-size:13px;">
                    @foreach ($venta->detalles as $detalle)
                        <tr>
                            <td style="padding:4px 0;border-bottom:1px solid #1f2937;color:#cbd5e1;">
                                {{ $detalle->producto?->nombre ?? 'Producto' }} × {{ $detalle->cantidad }}
                            </td>
                            <td style="padding:4px 0;border-bottom:1px solid #1f2937;color:#cbd5e1;text-align:right;white-space:nowrap;">
                                {{ \App\Support\Dinero::formatear($detalle->subtotal()) }}
                            </td>
                        </tr>
                    @endforeach
                </table>

                <p style="margin:0 0 12px;">
                    Adjuntamos tu comprobante de pago en PDF. También podés guardarlo
                    desde el correo para tus registros.
                </p>
                <p style="margin:0;">Te contactamos al teléfono que dejaste para coordinar la entrega.</p>
            </td>
        </tr>
        <tr>
            <td style="padding:0 24px 24px;font-size:12px;line-height:1.6;color:#64748b;border-top:1px solid #1f2937;">
                <p style="margin:16px 0 0;">Si tenés dudas, respondé este correo con tu número de pedido.</p>
            </td>
        </tr>
    </table>
</body>
</html>
