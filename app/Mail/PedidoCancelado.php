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
 * Aviso de pedido cancelado (T43). Lo disparan el panel, el enlace del
 * comprador y `pedidos:expirar` desde el mismo servicio de ventas.
 */
class PedidoCancelado extends Mailable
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
            subject: 'Pedido #'.$this->numero().' cancelado · Pixel Store',
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.pedido-cancelado',
            with: [
                'venta' => $this->venta,
                'numero' => $this->numero(),
                'motivo' => $this->motivo,
            ],
        );
    }

    private function numero(): string
    {
        return str_pad((string) $this->venta->id, 6, '0', STR_PAD_LEFT);
    }
}
