<?php

declare(strict_types=1);

namespace App\Mail;

use App\Models\Cotizacion;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/**
 * Aviso al cliente de que ventas aprobó su cotización.
 *
 * Lleva el enlace con token: la misma hoja muestra el total con descuento y,
 * cuando el pedido pasa a pago, el botón para pagar.
 */
class CotizacionAprobada extends Mailable implements ShouldQueue
{
    use Queueable;
    use SerializesModels;

    public function __construct(public readonly Cotizacion $cotizacion) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Tu cotización '.$this->cotizacion->numero.' fue aprobada — Pixel Store',
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.cotizacion-aprobada',
            with: [
                'cotizacion' => $this->cotizacion,
                'enlace' => $this->cotizacion->enlacePublico(),
            ],
        );
    }
}
