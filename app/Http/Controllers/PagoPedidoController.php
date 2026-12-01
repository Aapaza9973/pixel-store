<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Exceptions\DomainException;
use App\Models\Pago;
use App\Models\Venta;
use App\Services\PagosYaService;
use App\Services\VentaService;
use App\Support\Pagos\EntornoPagos;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

/**
 * Pago en línea del pedido web (HU-3.4).
 *
 * - `modo = simulado`  → aprueba el pedido y registra el pago sin cobrar de
 *   verdad. `EntornoPagos` impide que este modo arranque en producción.
 * - `modo = produccion` → crea el checkout de PagosYa y redirige. El pedido se
 *   acredita recién cuando llega el webhook firmado (`PagoWebhookController`).
 */
class PagoPedidoController extends Controller
{
    public function show(Venta $venta, string $token): View
    {
        $this->validar($venta, $token);

        return view('catalogo.pago', [
            'venta' => $venta->load(['detalles.producto', 'cliente']),
            'token' => $token,
            'simulado' => $this->esSimulado(),
        ]);
    }

    public function store(
        Venta $venta,
        string $token,
        VentaService $ventas,
        PagosYaService $pagosYa
    ): View|RedirectResponse {
        $this->validar($venta, $token);

        if (! $this->esSimulado()) {
            return $this->iniciarCheckout($venta, $token, $pagosYa);
        }

        try {
            $cobrado = $ventas->pagarPedidoWeb($venta, $venta->user_id);
        } catch (DomainException $e) {
            return view('catalogo.pedido-estado', [
                'venta' => $venta->fresh(['detalles.producto', 'cliente']),
                'accion' => 'sin_cambios',
                'mensaje' => $e->getUserMessage(),
            ]);
        }

        // El cobro simulado deja el pago registrado para que el cierre de caja
        // lo cuente igual que un cobro de mostrador.
        Pago::firstOrCreate(
            ['venta_id' => $cobrado->id],
            [
                'monto' => $cobrado->total,
                'metodo' => 'Tarjeta',
                'estado' => 'Completado',
                'referencia' => 'SIMULADO-'.$cobrado->id,
            ]
        );

        return view('catalogo.pedido-estado', [
            'venta' => $cobrado->fresh(['detalles.producto', 'cliente']),
            'accion' => 'confirmado',
            'mensaje' => 'Pago aprobado en modo simulación. Te contactamos para coordinar la entrega.',
        ]);
    }

    /**
     * Crea el checkout de PagosYa y manda al comprador al proveedor.
     *
     * El pedido queda `Pendiente` a propósito: el retorno del navegador no
     * acredita nada. Solo el webhook firmado cambia el estado.
     */
    private function iniciarCheckout(Venta $venta, string $token, PagosYaService $pagosYa): View|RedirectResponse
    {
        try {
            $checkoutUrl = $pagosYa->crearCheckout($venta, $token);
        } catch (DomainException $e) {
            return view('catalogo.pedido-estado', [
                'venta' => $venta->fresh(['detalles.producto', 'cliente']),
                'accion' => 'sin_cambios',
                'mensaje' => $e->getUserMessage(),
            ]);
        }

        return redirect()->away($checkoutUrl);
    }

    private function esSimulado(): bool
    {
        return config('pagos.modo') === 'simulado';
    }

    private function validar(Venta $venta, string $token): void
    {
        $modo = (string) config('pagos.modo');

        abort_unless(in_array($modo, EntornoPagos::MODOS, true), 404);

        // PagosYa es el único proveedor implementado: declarar otro con el modo
        // en producción es una configuración inválida, no un cobro.
        $proveedor = (string) config('pagos.proveedor');

        abort_if($modo !== 'simulado' && $proveedor !== '' && $proveedor !== 'pagosya', 404);

        abort_unless($venta->origen === 'web', 404);
        abort_unless(
            is_string($venta->token_confirmacion)
                && $venta->token_confirmacion !== ''
                && hash_equals($venta->token_confirmacion, $token),
            404
        );
    }
}
