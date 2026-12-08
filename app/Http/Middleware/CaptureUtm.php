<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * HU-S3-07: captura de parámetros UTM.
 *
 * Guarda en la sesión la primera campaña con la que llegó el visitante y la
 * conserva el resto de la sesión (atribución de primer toque). Solo lee de la
 * query string, descarta nulos, recorta a 255 caracteres —el ancho de las
 * columnas de `ventas`— y nunca escribe valores arbitrarios del cliente.
 */
class CaptureUtm
{
    /** Parámetros admitidos, en el mismo orden que las columnas de `ventas`. */
    private const PARAMETROS = [
        'utm_source',
        'utm_medium',
        'utm_campaign',
        'utm_term',
        'utm_content',
    ];

    public function handle(Request $request, Closure $next): Response
    {
        if ($request->isMethod('GET')
            && $request->hasSession()
            && ! $request->session()->has('utm')) {

            $utm = [];

            foreach (self::PARAMETROS as $parametro) {
                $valor = $request->query($parametro);

                if (! is_string($valor)) {
                    continue;
                }

                $valor = trim(str_replace("\0", '', $valor));

                if ($valor !== '') {
                    $utm[$parametro] = mb_substr($valor, 0, 255);
                }
            }

            if ($utm !== []) {
                $request->session()->put('utm', $utm);
            }
        }

        return $next($request);
    }
}
