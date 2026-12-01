<?php

declare(strict_types=1);

/*
|--------------------------------------------------------------------------
| Pagos en línea
|--------------------------------------------------------------------------
|
| `modo` = simulado  → el botón de pago aprueba el pedido sin cobrar de verdad.
|                       Solo se permite fuera de producción: `EntornoPagos`
|                       corta el arranque del request si llega a producción.
| `modo` = produccion → el pago simulado responde 404 y el cobro lo resuelve
|                       el proveedor configurado en `proveedor`.
|
| Proveedor habilitado: **PagosYa** (sandbox aprobado el 2026-12-01). Stripe y
| PayPal no habilitan cuentas de comercio en Bolivia, así que no son opción.
| La API key y el secreto del webhook solo viven en `.env`, nunca en el
| repositorio ni en código que llegue al navegador.
|
*/

$ambientePagosYa = env('PAGOSYA_AMBIENTE') ?: 'sandbox';

return [
    'modo' => env('PAGOS_MODO', 'simulado'),

    'proveedor' => env('PAGOS_PROVEEDOR'),

    'pagosya' => [
        // sandbox → sandbox-create-checkout, solo acepta claves sk_test_…
        // produccion → create-external-checkout, claves pk_live_…
        'ambiente' => $ambientePagosYa,

        // Secreto del comercio. Nunca en frontend ni en el repositorio.
        'api_key' => env('PAGOSYA_API_KEY'),

        // Secreto de firma del webhook: es DISTINTO de la API key.
        'webhook_secret' => env('PAGOSYA_WEBHOOK_SECRET'),

        'moneda' => 'BOB',

        // `ambiente` elige el endpoint: sandbox y producción son URLs distintas.
        'urls' => [
            'sandbox' => 'https://nbjwpakpimrqfocsxkda.supabase.co/functions/v1/sandbox-create-checkout',
            'produccion' => 'https://nbjwpakpimrqfocsxkda.supabase.co/functions/v1/create-external-checkout',
            'estado' => 'https://nbjwpakpimrqfocsxkda.supabase.co/functions/v1/get-checkout-status',
        ],
    ],
];
