<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Contracts\PasarelaPago;
use App\Exceptions\DomainException;
use App\Models\Pago;
use App\Models\Venta;
use App\Services\PagosYaService;
use App\Services\StripeService;
use App\Services\VentaService;
use App\Support\Pagos\EntornoPagos;
use App\Support\Pagos\EstadoCheckout;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Log;
use Illuminate\View\View;

/**
 * Pago en línea del pedido web (HU-3.4) y vuelta del checkout (T04).
 *
 * - `modo = simulado`  → aprueba el pedido y registra el pago sin cobrar de
 *   verdad. `EntornoPagos` impide que este modo arranque en producción.
 * - `modo = produccion` → crea el checkout de la pasarela configurada (PagosYa
 *   con QR o Stripe con tarjeta), guarda el `checkout_id` como pago `Pendiente`
 *   y redirige. El pedido se acredita recién cuando llega el webhook firmado
 *   (`PagoWebhookController` o `StripeWebhookController`).
 * - `retorno` / `cancelado` son las URLs a las que el comprador vuelve: solo
 *   consultan el estado del checkout y lo muestran. Volver del checkout no
 *   acredita nada, ni siquiera cuando el proveedor dice `completed`.
 */
class PagoPedidoController extends Controller
{
    public function show(Venta $venta, string $token, PasarelaPago $pasarela): View
    {
        $this->validar($venta, $token);

        return view('catalogo.pago', [
            'venta' => $venta->load(['detalles.producto', 'cliente']),
            'token' => $token,
            'simulado' => $this->esSimulado(),
            // El nombre lo decide la pasarela: la vista no nombra proveedores.
            'pasarela' => $pasarela,
        ]);
    }

    public function store(
        Venta $venta,
        string $token,
        VentaService $ventas,
        PasarelaPago $pasarela
    ): View|RedirectResponse {
        $this->validar($venta, $token);

        if (! $this->esSimulado()) {
            return $this->iniciarCheckout($venta, $token, $pasarela);
        }

        try {
            // T47: `pagarPedidoWeb` ya deja el `Pago`; no se crea a mano acá.
            $cobrado = $ventas->pagarPedidoWeb($venta, $venta->user_id, 'Tarjeta', 'SIMULADO-'.$venta->id);
        } catch (DomainException $e) {
            return view('catalogo.pedido-estado', [
                'venta' => $venta->fresh(['detalles.producto', 'cliente']),
                'accion' => 'sin_cambios',
                'mensaje' => $e->getUserMessage(),
            ]);
        }

        return view('catalogo.pedido-estado', [
            'venta' => $cobrado->fresh(['detalles.producto', 'cliente']),
            'accion' => 'confirmado',
            'mensaje' => 'Pago aprobado en modo simulación. Te contactamos para coordinar la entrega.',
        ]);
    }

    /**
     * Vuelta satisfactoria del checkout (`success_url`).
     */
    public function retorno(Venta $venta, string $token, PasarelaPago $pasarela): View
    {
        return $this->volverDelCheckout($venta, $token, $pasarela, cancelado: false);
    }

    /**
     * Vuelta cancelada del checkout (`cancel_url`).
     *
     * También consulta el estado: el comprador puede haber pagado y después
     * tocar "volver", así que el mensaje no se decide por la URL de vuelta.
     */
    public function cancelado(Venta $venta, string $token, PasarelaPago $pasarela): View
    {
        return $this->volverDelCheckout($venta, $token, $pasarela, cancelado: true);
    }

    /**
     * Crea el checkout de la pasarela activa, guarda su identificador y manda al
     * comprador.
     *
     * El pago queda `Pendiente` con el `checkout_id` en `referencia`: es lo que
     * permite consultar el estado al volver y conciliar si el webhook no llega.
     * El pedido sigue `Pendiente` a propósito. El proveedor y el método los
     * informa la pasarela: QR para PagosYa, Tarjeta para Stripe.
     *
     * Si la pasarela no devuelve `checkout_url` (sandbox de PagosYa) se muestra
     * el QR en la propia tienda; el comprador vuelve a consultar el estado con la
     * ruta de retorno, que es la misma que usa el checkout hospedado.
     */
    private function iniciarCheckout(Venta $venta, string $token, PasarelaPago $pasarela): View|RedirectResponse
    {
        try {
            $checkout = $pasarela->crearCheckout($venta, $token);
        } catch (DomainException $e) {
            return view('catalogo.pedido-estado', [
                'venta' => $venta->fresh(['detalles.producto', 'cliente']),
                'accion' => 'sin_cambios',
                'mensaje' => $e->getUserMessage(),
            ]);
        }

        Pago::updateOrCreate(
            ['venta_id' => $venta->id],
            [
                'monto' => $venta->total,
                'metodo' => $pasarela->metodo(),
                'estado' => 'Pendiente',
                'referencia' => $checkout['checkout_id'],
                'proveedor' => $pasarela->proveedor(),
                'estado_externo' => null,
            ]
        );

        if ($checkout['checkout_url'] === '') {
            return view('catalogo.pago-qr', [
                'venta' => $venta->fresh(['detalles.producto', 'cliente']),
                'token' => $token,
                'pasarela' => $pasarela,
                'qr' => $checkout['qr'],
            ]);
        }

        return redirect()->away($checkout['checkout_url']);
    }

    /**
     * Resuelve qué mostrar al comprador según el pedido y el estado real del
     * checkout. No cambia el estado del pedido: eso lo hace el webhook firmado.
     */
    private function volverDelCheckout(
        Venta $venta,
        string $token,
        PasarelaPago $pasarela,
        bool $cancelado
    ): View {
        $this->validar($venta, $token);

        $venta->refresh();
        $pago = $venta->pagos()->latest('id')->first();
        $referenciaDelPago = $pago?->referencia;
        $referencia = trim((string) ($referenciaDelPago ?? ''));

        if ($referencia === '') {
            return $this->vistaEstado(
                $venta,
                'sin_cambios',
                'No encontramos un checkout de pago para este pedido. Si ya pagaste, escribinos con el número de pedido.'
            );
        }

        if ($this->esSimulado()) {
            return $this->vistaEstado(
                $venta,
                'sin_cambios',
                'Este pedido está en modo simulación: no hay un cobro externo que consultar.'
            );
        }

        try {
            $estado = $pasarela->consultarEstado($referencia);
        } catch (DomainException $e) {
            Log::warning('No se pudo consultar el checkout al volver del pago.', [
                'venta_id' => $venta->id,
                'checkout_id' => $referencia,
                'error' => $e->getMessage(),
            ]);

            return $this->vistaEstado($venta, 'sin_cambios', $e->getUserMessage());
        }

        // T02: quién cobró y qué dijo el proveedor, sin tocar `estado`. El pago
        // sigue `Pendiente` hasta el webhook firmado, pero el caso «el banco
        // confirmó y el webhook no llegó» queda consultable en la tabla.
        $pago?->update([
            'proveedor' => $pasarela->proveedor(),
            'estado_externo' => $estado->estado === '' ? null : substr($estado->estado, 0, 40),
        ]);

        return $this->mensajeSegunEstado($venta, $estado, $token, $cancelado);
    }

    private function mensajeSegunEstado(Venta $venta, EstadoCheckout $estado, string $token, bool $cancelado): View
    {
        if ($venta->estado === 'Pagado') {
            return $this->vistaEstado($venta, 'confirmado', 'Pago confirmado. Estamos preparando tu pedido.');
        }

        if ($venta->estado !== 'Pendiente') {
            return $this->vistaEstado(
                $venta,
                'cancelado',
                "Tu pedido figura como {$venta->estado}. Si tenés dudas, escribinos con el número de pedido."
            );
        }

        if ($estado->acredita()) {
            // El banco cobró pero el webhook todavía no llegó. El retorno NO
            // acredita: solo el webhook firmado cambia el estado. Se avisa para
            // que el comprador no pague dos veces y queda el rastro para conciliar.
            Log::warning('La pasarela informa el checkout como completed sin webhook registrado.', [
                'venta_id' => $venta->id,
                'checkout_id' => $estado->checkoutId,
                'monto' => $estado->monto,
                'moneda' => $estado->moneda,
            ]);

            return $this->vistaEstado(
                $venta,
                'sin_cambios',
                'El banco confirmó tu pago y estamos registrando la acreditación. '
                .'El pedido se actualiza en los próximos segundos: no hace falta pagar de nuevo.'
            );
        }

        if (in_array($estado->estado, [EstadoCheckout::PENDIENTE, EstadoCheckout::PROCESANDO], true)) {
            return $this->vistaEstado(
                $venta,
                'sin_cambios',
                'Tu pago está en proceso: el banco todavía no confirma la operación. '
                .'Volvé a entrar en unos segundos.'
            );
        }

        if (! $estado->esConocido()) {
            return $this->vistaEstado(
                $venta,
                'sin_cambios',
                'No pudimos confirmar el estado del pago con la pasarela. '
                .'Si ya pagaste, volvé a entrar en unos minutos.',
                $this->urlReintento($venta, $token)
            );
        }

        return $this->vistaEstado(
            $venta,
            'cancelado',
            $cancelado
                ? 'Volviste sin completar el pago. Tu pedido sigue reservado por unos minutos.'
                : 'El checkout de pago venció o no se completó. Tu pedido sigue reservado por unos minutos.',
            $this->urlReintento($venta, $token)
        );
    }

    private function vistaEstado(Venta $venta, string $accion, string $mensaje, ?string $reintentar = null): View
    {
        return view('catalogo.pedido-estado', [
            'venta' => $venta->fresh(['detalles.producto', 'cliente']),
            'accion' => $accion,
            'mensaje' => $mensaje,
            'reintentar' => $reintentar,
        ]);
    }

    private function urlReintento(Venta $venta, string $token): string
    {
        return route('pedido.pagar.form', ['venta' => $venta->id, 'token' => $token]);
    }

    private function esSimulado(): bool
    {
        return config('pagos.modo') === 'simulado';
    }

    private function validar(Venta $venta, string $token): void
    {
        $modo = (string) config('pagos.modo');

        abort_unless(in_array($modo, EntornoPagos::MODOS, true), 404);

        // Solo las pasarelas implementadas pueden cobrar en producción: otra
        // clave en `PAGOS_PROVEEDOR` es un error de configuración, no un cobro.
        $proveedor = (string) config('pagos.proveedor');

        abort_if(
            $modo !== 'simulado'
                && $proveedor !== ''
                && ! in_array($proveedor, [PagosYaService::PROVEEDOR, StripeService::PROVEEDOR], true),
            404
        );

        abort_unless($venta->origen === 'web', 404);
        abort_unless(
            is_string($venta->token_confirmacion)
                && $venta->token_confirmacion !== ''
                && hash_equals($venta->token_confirmacion, $token),
            404
        );
    }
}
