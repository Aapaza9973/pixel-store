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
 * Aviso interno de pedido nuevo (T43): sale al destinatario configurado en
 * `mail.pedidos.destinatario`, nunca a una dirección hardcodeada.
 */
class PedidoNuevoInterno extends Mailable
{
    use Queueable;
    use SerializesModels;

    public function __construct(public readonly Venta $venta) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Nuevo pedido web #'.$this->numero().' · Pixel Store',
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.pedido-nuevo-interno',
            with: [
                'venta' => $this->venta,
                'numero' => $this->numero(),
                'urlPedido' => route('admin.pedidos-web.show', $this->venta),
            ],
        );
    }

    private function numero(): string
    {
        return str_pad((string) $this->venta->id, 6, '0', STR_PAD_LEFT);
    }
}
