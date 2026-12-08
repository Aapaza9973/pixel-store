<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Exceptions\DomainException;
use App\Http\Requests\ComprobantePagoRequest;
use App\Models\Venta;
use App\Services\ComprobantePagoService;
use Illuminate\View\View;

/**
 * Subida del comprobante de transferencia (T42).
 *
 * Ruta pública con el token de 48 caracteres del pedido: la misma credencial
 * que los enlaces del correo, sin sesión. El comprobante queda `Pendiente` y lo
 * resuelve la conciliación; esta pantalla no acredita el pago.
 */
class ComprobantePagoController extends Controller
{
    public function show(Venta $venta, string $token): View
    {
        $this->validar($venta, $token);

        return view('catalogo.comprobante', [
            'venta' => $venta->load(['detalles.producto', 'cliente']),
            'token' => $token,
            'comprobante' => $venta->comprobantes()->latest('id')->first(),
            'enviado' => false,
            'error' => null,
        ]);
    }

    public function store(
        ComprobantePagoRequest $request,
        Venta $venta,
        string $token,
        ComprobantePagoService $comprobantes
    ): View {
        $this->validar($venta, $token);

        try {
            $comprobante = $comprobantes->registrar($venta, $request->file('comprobante'));
        } catch (DomainException $e) {
            return view('catalogo.comprobante', [
                'venta' => $venta->fresh(['detalles.producto', 'cliente']),
                'token' => $token,
                'comprobante' => $venta->comprobantes()->latest('id')->first(),
                'enviado' => false,
                'error' => $e->getUserMessage(),
            ]);
        }

        return view('catalogo.comprobante', [
            'venta' => $venta->fresh(['detalles.producto', 'cliente']),
            'token' => $token,
            'comprobante' => $comprobante,
            'enviado' => true,
            'error' => null,
        ]);
    }

    private function validar(Venta $venta, string $token): void
    {
        abort_unless($venta->origen === 'web', 404);
        abort_unless(
            is_string($venta->token_confirmacion)
                && $venta->token_confirmacion !== ''
                && hash_equals($venta->token_confirmacion, $token),
            404
        );
    }
}
