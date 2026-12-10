<?php

declare(strict_types=1);

/*
|--------------------------------------------------------------------------
| Datos públicos de la tienda
|--------------------------------------------------------------------------
|
| Única fuente de la dirección, el horario y el contacto. La usan el pie del
| catálogo (layouts/public) y las tres páginas legales; no repetir estos
| datos en Blade.
|
| Dirección y horario: «Doc requerimientos/Tarea 3.docx».
|
*/

// Un solo número: el enlace de WhatsApp se arma con sus dígitos.
$whatsapp = '+591 689 71745';

return [
    'direccion' => 'Mall Gran Vía, Av. Perú, Vita',
    'ciudad' => 'La Paz, Bolivia',

    // Sin días: el documento no los especifica.
    'horario' => '10:00 – 20:00',

    // Texto que se ve en pantalla, por ejemplo «+591 689 71745».
    'whatsapp' => $whatsapp,

    // Enlace wa.me: mismo número, sin signos ni espacios.
    'whatsapp_url' => 'https://wa.me/'.str_replace(['+', ' '], '', $whatsapp),

    'email' => env('TIENDA_EMAIL_CONTACTO', 'info@pixelstore.com.bo'),
];
