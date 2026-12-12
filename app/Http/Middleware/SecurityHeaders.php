<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Cabeceras de seguridad para todas las respuestas del grupo `web`.
 *
 * La CSP es pragmática a propósito: Alpine.js evalúa expresiones con
 * `new Function` (necesita `'unsafe-eval'`) y las vistas todavía tienen
 * `onsubmit`/`onclick` en línea y bloques `<script>` (necesitan
 * `'unsafe-inline'`). Lo que sí queda cerrado es lo peligroso: `object-src`,
 * `base-uri`, `form-action` y `frame-ancestors`.
 *
 * Endurecerla (nonce + quitar los handlers en línea) es un paso aparte.
 */
class SecurityHeaders
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        if (! config('seguridad.cabeceras.habilitadas', true)) {
            return $response;
        }

        $cabeceras = [
            // Nadie puede enmarcar el panel ni el catálogo (clickjacking).
            'X-Frame-Options' => 'DENY',
            // No filtra la ruta interna a sitios externos.
            'Referrer-Policy' => 'strict-origin-when-cross-origin',
            'Content-Security-Policy' => $this->politica(),
        ];

        // HSTS solo tiene sentido sobre HTTPS y el navegador lo ignora en HTTP.
        // Se envía al final para que el proxy no lo reescriba con un valor menor.
        if ($request->secure() && config('seguridad.cabeceras.hsts', true)) {
            $maxAge = (int) config('seguridad.cabeceras.hsts_max_age', 31536000);
            $cabeceras['Strict-Transport-Security'] = "max-age={$maxAge}; includeSubDomains";
        }

        foreach ($cabeceras as $nombre => $valor) {
            // Respeta una cabecera que ya puso un controlador o el proxy.
            if (! $response->headers->has($nombre)) {
                $response->headers->set($nombre, $valor);
            }
        }

        return $response;
    }

    private function politica(): string
    {
        $scripts = array_merge(
            ["'self'", "'unsafe-inline'", "'unsafe-eval'"],
            $this->origenes(config('seguridad.csp.scripts')),
        );

        $estilos = array_merge(
            ["'self'", "'unsafe-inline'"],
            $this->origenes(config('seguridad.csp.estilos')),
        );

        $fuentes = array_merge(
            ["'self'", 'data:'],
            $this->origenes(config('seguridad.csp.fuentes')),
        );

        $imagenes = ["'self'", 'data:', 'blob:'];
        $imagenes = array_merge($imagenes, $this->origenes(config('seguridad.csp.imagenes')));

        // 'self' primero: todos los fetch y el webhook van al mismo origen.
        $conexiones = ["'self'"];

        // El pago en línea termina en el checkout del proveedor. El envío del
        // formulario sigue la redirección, así que `form-action` debe incluir
        // el origen o el navegador cancela la navegación.
        $formularios = array_merge(
            ["'self'"],
            $this->origenes(config('seguridad.csp.formularios')),
        );

        // Vite sirve CSS, JS y el websocket de HMR desde su propio puerto.
        // Sin IPv6 entre corchetes: Chrome marca `http://[::1]:5173` como
        // origen inválido y llena la consola con un error por cada página.
        if (config('app.debug')) {
            $scripts[] = 'http://localhost:5173';
            $scripts[] = 'http://127.0.0.1:5173';
            $conexiones[] = 'http://localhost:5173';
            $conexiones[] = 'http://127.0.0.1:5173';
            $conexiones[] = 'ws://localhost:5173';
            $conexiones[] = 'ws://127.0.0.1:5173';
        }

        $directivas = [
            'default-src' => ["'self'"],
            'script-src' => $scripts,
            'style-src' => $estilos,
            'font-src' => $fuentes,
            'img-src' => $imagenes,
            'connect-src' => $conexiones,
            'object-src' => ["'none'"],
            'base-uri' => ["'self'"],
            'form-action' => $formularios,
            'frame-ancestors' => ["'none'"],
        ];

        $partes = [];

        foreach ($directivas as $directiva => $valores) {
            $partes[] = $directiva.' '.implode(' ', array_values(array_unique($valores)));
        }

        return implode('; ', $partes);
    }

    /**
     * Lista separada por comas en config; las comillas de CSP se respetan.
     *
     * @return list<string>
     */
    private function origenes(mixed $valor): array
    {
        if (! is_string($valor) || trim($valor) === '') {
            return [];
        }

        return array_values(array_filter(array_map('trim', explode(',', $valor))));
    }
}
