<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <title>Pago no validado — Pixel Store</title>
</head>
<body style="margin:0;padding:24px;background:#0b1120;font-family:Arial,Helvetica,sans-serif;color:#e2e8f0;">
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:560px;margin:0 auto;background:#111827;border:1px solid #1f2937;border-radius:12px;">
        <tr>
            <td style="padding:24px 24px 8px;">
                <p style="margin:0;font-size:11px;letter-spacing:2px;text-transform:uppercase;color:#94a3b8;">Pixel Store</p>
                <h1 style="margin:8px 0 0;font-size:22px;color:#f8fafc;">No pudimos validar tu pago</h1>
            </td>
        </tr>
        <tr>
            <td style="padding:8px 24px 8px;font-size:14px;line-height:1.6;color:#cbd5e1;">
                <p style="margin:0 0 12px;">Hola {{ $venta->cliente?->nombre ?? 'gracias por tu compra' }},</p>
                <p style="margin:0 0 12px;">
                    El comprobante del pedido <strong style="color:#f8fafc;">#{{ $numero }}</strong>
                    no pudo validarse. El pedido sigue reservado y pendiente de pago.
                </p>
                <p style="margin:0 0 8px;">Motivo:</p>
                <p style="margin:0 0 20px;padding:12px 16px;border-left:3px solid #f59e0b;background:#0f172a;color:#f8fafc;">
                    {{ $motivo }}
                </p>
            </td>
        </tr>
        @if ($urlComprobante)
            <tr>
                <td style="padding:0 24px 24px;">
                    <a href="{{ $urlComprobante }}"
                       style="display:inline-block;padding:12px 20px;border-radius:8px;background:#2563eb;color:#ffffff;font-size:14px;font-weight:bold;text-decoration:none;">
                        Subir un comprobante nuevo
                    </a>
                </td>
            </tr>
        @endif
        <tr>
            <td style="padding:0 24px 24px;font-size:12px;line-height:1.6;color:#64748b;border-top:1px solid #1f2937;">
                <p style="margin:16px 0 0;">El enlace es personal: no lo compartas.</p>
            </td>
        </tr>
    </table>
</body>
</html>
