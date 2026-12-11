<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Cabeceras de seguridad
    |--------------------------------------------------------------------------
    |
    | `App\Http\Middleware\SecurityHeaders` las agrega a toda respuesta del
    | grupo `web`. El interruptor permite apagarlas sin tocar el código (por
    | ejemplo, mientras se depura un problema de CSP en producción).
    |
    */

    'cabeceras' => [
        'habilitadas' => (bool) env('SECURITY_HEADERS', true),

        // HSTS solo se envía sobre HTTPS. Se puede apagar si un dominio aún
        // sirve HTTP y no está listo para el cambio permanente.
        'hsts' => (bool) env('SECURITY_HSTS', true),

        // 1 año. Subir solo cuando todos los subdominios sean HTTPS.
        'hsts_max_age' => (int) env('SECURITY_HSTS_MAX_AGE', 31536000),
    ],

    /*
    |--------------------------------------------------------------------------
    | Orígenes extra de la CSP
    |--------------------------------------------------------------------------
    |
    | Listas separadas por comas. El resto de la política vive en el middleware:
    | `'self'` más lo que requiere Alpine y Vite. Para agregar, por ejemplo, un
    | CDN de imágenes: SECURITY_CSP_IMAGENES=https://cdn.ejemplo.com
    |
    */

    'csp' => [
        'scripts' => env('SECURITY_CSP_SCRIPTS', 'https://cdn.jsdelivr.net'),
        'estilos' => env('SECURITY_CSP_ESTILOS', 'https://fonts.bunny.net'),
        'fuentes' => env('SECURITY_CSP_FUENTES', 'https://fonts.bunny.net'),
        'imagenes' => env('SECURITY_CSP_IMAGENES', ''),

        // `form-action` limita a dónde puede ir un formulario. El pago en línea
        // manda al comprador al checkout del proveedor con un POST que
        // redirige: si el origen falta acá, el navegador cancela el envío y el
        // comprador no llega nunca al cobro. Cada proveedor nuevo suma el suyo
        // separado por comas (SEGURIDAD_CSP_FORMULARIOS).
        'formularios' => env('SECURITY_CSP_FORMULARIOS', 'https://checkout.stripe.com'),
    ],

];
