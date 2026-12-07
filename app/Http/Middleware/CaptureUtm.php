<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CaptureUtm
{
    /**
     * HU-S3-07: Capturar los parametros UTM
     * y conservarlos durante la sesion del cliente.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $parametros = [
            'utm_source',
            'utm_medium',
            'utm_campaign',
            'utm_term',
            'utm_content',
        ];

        if ($request->isMethod('GET')
            && $request->hasSession()
            && ! $request->session()->has('utm')) {

            $utm = [];
            $query = $request->query();

            foreach ($parametros as $parametro) {
                $valor = $query[$parametro] ?? null;

                if (is_string($valor)) {
                    $valor = trim(str_replace("\0", '', $valor));

                    if ($valor !== '') {
                        $utm[$parametro] = mb_substr($valor, 0, 255);
                    }
                }
            }

            if ($utm !== []) {
                $request->session()->put('utm', $utm);
            }
        }

        return $next($request);
    }
}
