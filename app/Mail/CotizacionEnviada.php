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
 * Envío de la cotización al cliente (HU-2.1b). Va a la cola: el correo lleva
 * el detalle completo y el enlace con token a la hoja pública.
 */
class CotizacionEnviada extends Mailable implements ShouldQueue
{
    use Queueable;
    use SerializesModels;

    public function __construct(public readonly Cotizacion $cotizacion) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Cotización '.$this->cotizacion->numero.' — Pixel Store',
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.cotizacion',
            with: [
                'cotizacion' => $this->cotizacion,
                // Enlace con token: el cliente vuelve a ver su cotización sin cuenta.
                'enlace' => $this->cotizacion->enlacePublico(),
            ],
        );
    }
}
