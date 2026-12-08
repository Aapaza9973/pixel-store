<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <title>Pedido cancelado — Pixel Store</title>
</head>
<body style="margin:0;padding:24px;background:#0b1120;font-family:Arial,Helvetica,sans-serif;color:#e2e8f0;">
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:560px;margin:0 auto;background:#111827;border:1px solid #1f2937;border-radius:12px;">
        <tr>
            <td style="padding:24px 24px 8px;">
                <p style="margin:0;font-size:11px;letter-spacing:2px;text-transform:uppercase;color:#94a3b8;">Pixel Store</p>
                <h1 style="margin:8px 0 0;font-size:22px;color:#f8fafc;">Pedido #{{ $numero }} cancelado</h1>
            </td>
        </tr>
        <tr>
            <td style="padding:8px 24px 24px;font-size:14px;line-height:1.6;color:#cbd5e1;">
                <p style="margin:0 0 12px;">Hola {{ $venta->cliente?->nombre ?? 'gracias por tu compra' }},</p>
                <p style="margin:0 0 12px;">
                    El pedido <strong style="color:#f8fafc;">#{{ $numero }}</strong> quedó cancelado
                    y liberamos el stock que estaba reservado.
                </p>
                <p style="margin:0 0 12px;padding:12px 16px;border-left:3px solid #64748b;background:#0f172a;color:#cbd5e1;">
                    {{ $motivo }}
                </p>
                <p style="margin:0;">Si fue un error, podés volver a comprar cuando quieras.</p>
            </td>
        </tr>
        <tr>
            <td style="padding:0 24px 24px;font-size:12px;line-height:1.6;color:#64748b;border-top:1px solid #1f2937;">
                <p style="margin:16px 0 0;">No se realizó ningún cobro por este pedido.</p>
            </td>
        </tr>
    </table>
</body>
</html>
