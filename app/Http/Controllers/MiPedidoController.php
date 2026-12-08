<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Exceptions\DomainException;
use App\Models\Venta;
use App\Services\VentaService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Recuperación del pedido sin cuenta (HU-S3-04, T15).
 *
 * El comprador guarda número y token en su navegador al confirmar el checkout.
 * El token de 48 caracteres es la única credencial: sin él la ruta responde 404
 * y el throttle frena los intentos de adivinarlo.
 */
class MiPedidoController extends Controller
{
    public function index(Request $request): View
    {
        $pedido = trim((string) $request->query('pedido', ''));
        $token = trim((string) $request->query('token', ''));
        $venta = null;

        if ($pedido !== '') {
            $venta = $this->buscar($pedido, $token);
        }

        return view('catalogo.mi-pedido', [
            'venta' => $venta,
            'pedido' => $pedido,
            'token' => $token,
        ]);
    }

    public function cancelar(Request $request, VentaService $ventas): RedirectResponse
    {
        $datos = $request->validate([
            'pedido' => ['required', 'integer', 'min:1'],
            'token' => ['required', 'string', 'size:48'],
        ], [
            'pedido.required' => 'Falta el número de pedido.',
            'pedido.integer' => 'El número de pedido no es válido.',
            'token.required' => 'Falta el código del pedido.',
            'token.size' => 'El código del pedido no es válido.',
        ]);

        $venta = $this->buscar((string) $datos['pedido'], $datos['token']);

        try {
            $cancelado = $ventas->cancelarPedidoWeb(
                $venta,
                null,
                'Cancelaste tu pedido desde «Mi pedido».'
            );
        } catch (DomainException $e) {
            return back()->with('error', $e->getUserMessage());
        }

        $unidades = (int) $cancelado->detalles->sum('cantidad');

        return redirect()
            ->route('pedido.mi', ['pedido' => $cancelado->id, 'token' => $datos['token']])
            ->with(
                'success',
                'Pedido #'.str_pad((string) $cancelado->id, 6, '0', STR_PAD_LEFT)
                ." cancelado. Se liberaron {$unidades} unidad(es) del stock."
            );
    }

    /**
     * Un pedido web con token válido; cualquier otra combinación es 404.
     */
    private function buscar(string $pedido, string $token): Venta
    {
        abort_unless(ctype_digit($pedido) && mb_strlen($token) === 48, 404);

        $venta = Venta::query()
            ->with(['cliente', 'detalles.producto', 'comprobantes'])
            ->where('origen', 'web')
            ->find((int) $pedido);

        abort_if($venta === null, 404);

        abort_unless(
            is_string($venta->token_confirmacion)
                && $venta->token_confirmacion !== ''
                && hash_equals($venta->token_confirmacion, $token),
            404
        );

        return $venta;
    }
}
