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
 * Aviso al comprador de que su comprobante fue rechazado (T43).
 *
 * Incluye el motivo que escribió el operador y el enlace con token para subir
 * un comprobante nuevo sin tener que buscar el correo del pedido.
 */
class PagoRechazado extends Mailable
{
    use Queueable;
    use SerializesModels;

    public function __construct(
        public readonly Venta $venta,
        public readonly string $motivo,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'No pudimos validar tu pago — pedido #'.$this->numero().' · Pixel Store',
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.pago-rechazado',
            with: [
                'venta' => $this->venta,
                'numero' => $this->numero(),
                'motivo' => $this->motivo,
                'urlComprobante' => $this->urlComprobante(),
            ],
        );
    }

    private function urlComprobante(): ?string
    {
        $token = $this->venta->token_confirmacion;

        if (! is_string($token) || $token === '') {
            return null;
        }

        return route('pedido.comprobante.form', [
            'venta' => $this->venta->id,
            'token' => $token,
        ]);
    }

    private function numero(): string
    {
        return str_pad((string) $this->venta->id, 6, '0', STR_PAD_LEFT);
    }
}
