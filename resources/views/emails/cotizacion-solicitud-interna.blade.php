<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <title>Nueva solicitud de cotización — Pixel Store</title>
</head>
<body style="margin:0;padding:24px;background:#0b1120;font-family:Arial,Helvetica,sans-serif;color:#e2e8f0;">
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:560px;margin:0 auto;background:#111827;border:1px solid #1f2937;border-radius:12px;">
        <tr>
            <td style="padding:24px 24px 8px;">
                <p style="margin:0;font-size:11px;letter-spacing:2px;text-transform:uppercase;color:#94a3b8;">Pixel Store · aviso interno</p>
                <h1 style="margin:8px 0 0;font-size:22px;color:#f8fafc;">Nueva solicitud de cotización</h1>
                <p style="margin:6px 0 0;font-size:13px;color:#94a3b8;">{{ $cotizacion->numero }} · solicitada desde el catálogo</p>
            </td>
        </tr>
        <tr>
            <td style="padding:8px 24px 8px;font-size:14px;line-height:1.6;color:#cbd5e1;">
                <p style="margin:0 0 12px;">
                    <strong style="color:#f8fafc;">{{ $cotizacion->nombre_cliente }}</strong>
                    pidió una cotización por
                    <strong style="color:#f8fafc;">{{ \App\Support\Dinero::formatear((float) $cotizacion->total) }}</strong>.
                </p>
                <p style="margin:0 0 6px;">Contacto: {{ $cotizacion->telefono ?: 'sin teléfono' }} · {{ $cotizacion->email ?: 'sin correo' }}</p>
                <p style="margin:0 0 6px;">Productos: {{ $cotizacion->items->count() }} · válida {{ $cotizacion->validez_dias }} días</p>
                <p style="margin:0 0 20px;">NIT / CI: {{ $cotizacion->nit_ci ?: 'sin dato' }}</p>
            </td>
        </tr>
        <tr>
            <td style="padding:0 24px 24px;">
                <a href="{{ $urlPanel }}"
                   style="display:inline-block;padding:12px 20px;border-radius:8px;background:#2563eb;color:#ffffff;font-size:14px;font-weight:bold;text-decoration:none;">
                    Abrir la cotización en el panel
                </a>
                @if ($urlPublica)
                    <p style="margin:16px 0 0;font-size:12px;line-height:1.6;color:#94a3b8;">
                        Enlace del cliente:<br>
                        <a href="{{ $urlPublica }}" style="color:#93c5fd;word-break:break-all;">{{ $urlPublica }}</a>
                    </p>
                @endif
            </td>
        </tr>
        <tr>
            <td style="padding:0 24px 24px;font-size:12px;line-height:1.6;color:#64748b;border-top:1px solid #1f2937;">
                <p style="margin:16px 0 0;">Respondé al cliente para confirmar precio, stock y entrega.</p>
            </td>
        </tr>
    </table>
</body>
</html>
