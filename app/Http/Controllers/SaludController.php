<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Throwable;

/**
 * Estado del sistema para monitoreo externo.
 *
 * Devuelve solo tres booleanos y la hora: nada de credenciales ni versiones.
 * Sirve para que un vigilante externo avise cuando la base, la caché o el
 * disco dejan de responder (lineamiento «evitar un solo punto de falla»).
 */
class SaludController extends Controller
{
    public function __invoke(): JsonResponse
    {
        $checks = [
            'base_de_datos' => $this->probarDb(),
            'cache' => $this->probarCache(),
            'almacenamiento' => $this->probarDisco(),
        ];

        $ok = ! in_array(false, $checks, true);

        return response()->json([
            'ok' => $ok,
            'checks' => $checks,
            'hora' => now()->toIso8601String(),
        ], $ok ? 200 : 503);
    }

    private function probarDb(): bool
    {
        try {
            DB::select('select 1');

            return true;
        } catch (Throwable) {
            return false;
        }
    }

    private function probarCache(): bool
    {
        try {
            $clave = 'salud:'.now()->timestamp;
            Cache::put($clave, 'ok', 5);

            return Cache::get($clave) === 'ok';
        } catch (Throwable) {
            return false;
        }
    }

    private function probarDisco(): bool
    {
        try {
            $disco = Storage::disk('local');
            $ruta = 'salud.txt';
            $disco->put($ruta, 'ok');
            $leyo = $disco->get($ruta) === 'ok';
            $disco->delete($ruta);

            return $leyo;
        } catch (Throwable) {
            return false;
        }
    }
}
