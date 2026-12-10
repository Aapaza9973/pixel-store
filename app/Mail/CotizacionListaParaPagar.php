<?php

declare(strict_types=1);

namespace App\Mail;

use App\Models\Cotizacion;
use App\Models\Venta;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/**
 * Aviso al cliente de que su cotización aprobada pasó a pago.
 *
 * Lleva el enlace directo al formulario de pago, con el token de la venta.
 */
class CotizacionListaParaPagar extends Mailable implements ShouldQueue
{
    use Queueable;
    use SerializesModels;

    public function __construct(
        public readonly Cotizacion $cotizacion,
        public readonly Venta $venta,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Tu cotización '.$this->cotizacion->numero.' está lista para pagar — Pixel Store',
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.cotizacion-lista-para-pagar',
            with: [
                'cotizacion' => $this->cotizacion,
                'venta' => $this->venta,
                'numero' => str_pad((string) $this->venta->id, 6, '0', STR_PAD_LEFT),
                'enlacePago' => route('pedido.pagar.form', [
                    'venta' => $this->venta->id,
                    'token' => $this->venta->token_confirmacion,
                ]),
                'enlaceHoja' => $this->cotizacion->enlacePublico(),
            ],
        );
    }
}
