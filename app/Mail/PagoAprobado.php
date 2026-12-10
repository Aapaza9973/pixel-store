<?php

declare(strict_types=1);

namespace App\Mail;

use App\Models\Venta;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Attachment;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;
use Throwable;

/**
 * Aviso al comprador de que su pago quedó acreditado (T43).
 *
 * Lleva adjunto el comprobante del pedido: el correo llega desde cualquier
 * camino de cobro (webhook, panel, comprobante aprobado o modo simulado),
 * porque todos pasan por `VentaService::pagarPedidoWeb`.
 *
 * Va a la cola (`ShouldQueue`): armar el PDF con dompdf es lento y no debe
 * demorar ni ensuciar la respuesta del cobro. Requiere un worker corriendo.
 */
class PagoAprobado extends Mailable implements ShouldQueue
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

    /**
     * Comprobante en PDF. Si dompdf falla, el correo sale sin adjunto: el aviso
     * de pago es más importante que el archivo.
     */
    public function attachments(): array
    {
        // El worker rehidrata la venta desde la base: las relaciones que usa el
        // comprobante se cargan acá, no en el proceso que encoló el correo.
        $this->venta->loadMissing(['cliente', 'detalles.producto', 'pagos', 'cupon']);

        try {
            $pdf = Pdf::loadView('catalogo.recibo-pago', [
                'venta' => $this->venta,
                'numero' => $this->numero(),
            ])->output();
        } catch (Throwable $e) {
            report($e);

            return [];
        }

        return [
            Attachment::fromData(fn (): string => $pdf, 'comprobante-'.$this->numero().'.pdf')
                ->withMime('application/pdf'),
        ];
    }

    private function numero(): string
    {
        return str_pad((string) $this->venta->id, 6, '0', STR_PAD_LEFT);
    }
}
