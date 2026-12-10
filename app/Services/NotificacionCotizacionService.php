<?php

declare(strict_types=1);

namespace App\Services;

use App\Mail\CotizacionAprobada;
use App\Mail\CotizacionEnviada;
use App\Mail\CotizacionListaParaPagar;
use App\Mail\CotizacionSolicitudInterna;
use App\Models\Cotizacion;
use App\Models\Venta;
use Illuminate\Mail\Mailable;
use Illuminate\Support\Facades\Mail;
use Throwable;

/**
 * Correos de las cotizaciones pedidas desde el catálogo.
 *
 * Best-effort, igual que `NotificacionPedidoService`: un SMTP caído se reporta
 * y devuelve `false`, pero no interrumpe ni revierte la solicitud. Los correos
 * van a la cola; el envío real lo hace el worker.
 */
class NotificacionCotizacionService
{
    /**
     * Aviso al buzón interno de ventas con número, cliente y enlace.
     */
    public function solicitudInterna(Cotizacion $cotizacion): bool
    {
        $destinatario = config('mail.pedidos.destinatario');

        if (! is_string($destinatario) || trim($destinatario) === '') {
            return false;
        }

        return $this->encolar($destinatario, new CotizacionSolicitudInterna($cotizacion->loadMissing('items')), 'aviso interno de la cotización web', $cotizacion);
    }

    /**
     * Copia de la cotización al cliente que la pidió.
     */
    public function copiaCliente(Cotizacion $cotizacion): bool
    {
        return $this->alCliente($cotizacion, new CotizacionEnviada($cotizacion->loadMissing('items')), 'copia de la cotización');
    }

    /**
     * Aviso al cliente de que su solicitud fue aprobada, con el enlace a la
     * hoja aprobada. Sin correo del cliente no hay nada que enviar.
     */
    public function aprobada(Cotizacion $cotizacion): bool
    {
        // El enlace es la única credencial del cliente: se crea si faltaba.
        $cotizacion->asegurarToken();

        return $this->alCliente($cotizacion, new CotizacionAprobada($cotizacion->loadMissing(['items', 'venta'])), 'aprobación de la cotización');
    }

    /**
     * Aviso al cliente de que la cotización aprobada pasó a pago, con el
     * enlace directo al formulario de pago.
     */
    public function listaParaPagar(Cotizacion $cotizacion, Venta $venta): bool
    {
        if (! is_string($venta->token_confirmacion) || $venta->token_confirmacion === '') {
            return false;
        }

        return $this->alCliente($cotizacion, new CotizacionListaParaPagar($cotizacion->loadMissing('items'), $venta), 'pago de la cotización');
    }

    private function alCliente(Cotizacion $cotizacion, Mailable $mailable, string $contexto): bool
    {
        $destinatario = $cotizacion->email;

        if (! is_string($destinatario) || trim($destinatario) === '') {
            return false;
        }

        return $this->encolar($destinatario, $mailable, $contexto, $cotizacion);
    }

    private function encolar(string $destinatario, Mailable $mailable, string $contexto, Cotizacion $cotizacion): bool
    {
        try {
            Mail::to($destinatario)->send($mailable);

            return true;
        } catch (Throwable $e) {
            report($e);

            logger()->warning('No se pudo encolar el correo de '.$contexto.'.', [
                'cotizacion_id' => $cotizacion->id,
                'error' => $e->getMessage(),
            ]);

            return false;
        }
    }
}
