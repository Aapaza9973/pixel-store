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
 * Aviso interno de solicitud de cotización hecha desde el catálogo.
 *
 * Va al mismo destinatario que el aviso de pedido nuevo
 * (`mail.pedidos.destinatario`), nunca a una dirección hardcodeada.
 */
class CotizacionSolicitudInterna extends Mailable implements ShouldQueue
{
    use Queueable;
    use SerializesModels;

    public function __construct(public readonly Cotizacion $cotizacion) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Nueva solicitud de cotización '.$this->cotizacion->numero.' · Pixel Store',
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.cotizacion-solicitud-interna',
            with: [
                'cotizacion' => $this->cotizacion,
                'urlPanel' => route('admin.cotizaciones.show', $this->cotizacion),
                'urlPublica' => $this->cotizacion->enlacePublico(),
            ],
        );
    }
}
