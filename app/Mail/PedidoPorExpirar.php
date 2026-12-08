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
 * Recordatorio de pedido por vencer (T11/T43). Sale una sola vez por pedido:
 * `ventas.recordatorio_enviado_en` evita el duplicado.
 */
class PedidoPorExpirar extends Mailable
{
    use Queueable;
    use SerializesModels;

    public function __construct(
        public readonly Venta $venta,
        public readonly int $horas,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Tu pedido #'.$this->numero().' vence en '.$this->horas.' h · Pixel Store',
        );
    }

    public function content(): Content
    {
        $token = $this->venta->token_confirmacion;

        return new Content(
            view: 'emails.pedido-por-vencer',
            with: [
                'venta' => $this->venta,
                'numero' => $this->numero(),
                'horas' => $this->horas,
                'urlConfirmar' => is_string($token) && $token !== ''
                    ? route('pedido.confirmar', ['venta' => $this->venta->id, 'token' => $token])
                    : null,
                'urlCancelar' => is_string($token) && $token !== ''
                    ? route('pedido.cancelar', ['venta' => $this->venta->id, 'token' => $token])
                    : null,
            ],
        );
    }

    private function numero(): string
    {
        return str_pad((string) $this->venta->id, 6, '0', STR_PAD_LEFT);
    }
}
