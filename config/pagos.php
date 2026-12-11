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
| Proveedores implementados (se eligen con `PAGOS_PROVEEDOR`):
|
| - **pagosya** → checkout QR. Sandbox aprobado el 2026-12-01.
| - **stripe**  → Checkout Sessions con tarjeta. Bolivia no es país admitido
|                para cuentas nuevas, así que hoy solo corre en modo de
|                prueba de Stripe (claves `sk_test_…`).
|
| PayPal no habilita cobros de negocio en Bolivia, por eso no está acá. Las
| claves y los secretos de webhook solo viven en `.env`, nunca en el
| repositorio ni en código que llegue al navegador. Cada proveedor tiene su
| propio controlador de webhook porque la firma es distinta.
|
*/

$ambientePagosYa = env('PAGOSYA_AMBIENTE') ?: 'sandbox';

return [
    'modo' => env('PAGOS_MODO', 'simulado'),

    'proveedor' => env('PAGOS_PROVEEDOR'),

    'stripe' => [
        // Clave secreta de la API. En modo de prueba empieza con `sk_test_`;
        // nunca se usa `pk_…` acá: el checkout se crea desde el servidor.
        'secret_key' => env('STRIPE_SECRET_KEY'),

        // Secreto de firma del endpoint (empieza con `whsec_`). Es DISTINTO de
        // la clave secreta y se obtiene al crear el endpoint en el panel.
        'webhook_secret' => env('STRIPE_WEBHOOK_SECRET'),

        // Moneda de presentación. Stripe acepta BOB; se deja configurable por
        // si algún día conviene cobrar en USD.
        'moneda' => env('STRIPE_MONEDA') ?: 'BOB',
    ],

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
