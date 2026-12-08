<?php

declare(strict_types=1);

namespace App\Mail;

use App\Models\Venta;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/**
 * Aviso al comprador de que su pago quedó acreditado (T43).
 */
class PagoAprobado extends Mailable
{
    use Queueable;
    use SerializesModels;

    public function __construct(public readonly Venta $venta) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Pago confirmado — pedido #'.$this->numero().' · Pixel Store',
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.pago-aprobado',
            with: [
                'venta' => $this->venta,
                'numero' => $this->numero(),
            ],
        );
    }

    private function numero(): string
    {
        return str_pad((string) $this->venta->id, 6, '0', STR_PAD_LEFT);
    }
}
