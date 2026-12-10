<?php

declare(strict_types=1);

namespace App\Services;

use App\Mail\PagoAprobado;
use App\Mail\PagoRechazado;
use App\Mail\PedidoCancelado;
use App\Mail\PedidoNuevoInterno;
use App\Mail\PedidoPorExpirar;
use App\Models\Venta;
use Illuminate\Mail\Mailable;
use Illuminate\Support\Facades\Mail;
use Throwable;

/**
 * Envío de los correos de posventa (T43).
 *
 * Todos los envíos son *best-effort*: un SMTP caído se reporta y devuelve
 * `false`, pero nunca revierte ni interrumpe la transición de la venta. Los
 * métodos devuelven si el correo salió para que `pedidos:recordar` marque el
 * recordatorio solo cuando de verdad se envió.
 */
class NotificacionPedidoService
{
    public function pagoAprobado(Venta $venta): bool
    {
        // El correo muestra el detalle y arma el comprobante adjunto.
        $venta->loadMissing(['cliente', 'detalles.producto', 'pagos', 'cupon']);

        return $this->alComprador($venta, new PagoAprobado($venta), 'pago aprobado');
    }

    public function pagoRechazado(Venta $venta, string $motivo): bool
    {
        return $this->alComprador($venta, new PagoRechazado($venta, $motivo), 'pago rechazado');
    }

    public function pedidoCancelado(Venta $venta, string $motivo): bool
    {
        return $this->alComprador($venta, new PedidoCancelado($venta, $motivo), 'pedido cancelado');
    }

    public function pedidoPorVencer(Venta $venta, int $horas = 6): bool
    {
        return $this->alComprador($venta, new PedidoPorExpirar($venta, $horas), 'recordatorio de vencimiento');
    }

    /**
     * Aviso interno: va al buzón configurado, no a una dirección hardcodeada.
     */
    public function pedidoNuevoInterno(Venta $venta): bool
    {
        $destinatario = config('mail.pedidos.destinatario');

        if (! is_string($destinatario) || trim($destinatario) === '') {
            return false;
        }

        try {
            Mail::to($destinatario)->send(new PedidoNuevoInterno($venta));

            return true;
        } catch (Throwable $e) {
            report($e);

            return false;
        }
    }

    private function alComprador(Venta $venta, Mailable $mailable, string $contexto): bool
    {
        $email = $venta->cliente?->email;

        if (! is_string($email) || trim($email) === '') {
            return false;
        }

        try {
            Mail::to($email)->send($mailable);

            return true;
        } catch (Throwable $e) {
            report($e);

            logger()->warning('No se pudo enviar el correo de '.$contexto.' del pedido web.', [
                'venta_id' => $venta->id,
                'error' => $e->getMessage(),
            ]);

            return false;
        }
    }
}
