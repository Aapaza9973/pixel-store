<?php

declare(strict_types=1);

namespace App\Services;

use App\Exceptions\DomainException;
use App\Models\ComprobantePago;
use App\Models\Venta;
use Illuminate\Support\Facades\DB;

/**
 * Conciliación de los comprobantes de transferencia (T07).
 *
 * Aprobar es la única forma de acreditar un pago por transferencia: marca el
 * comprobante y cobra el pedido con el mismo camino que el mostrador
 * (`VentaService::pagarPedidoWeb`), así el asiento de ingreso y el stock quedan
 * igual que en cualquier venta. Rechazar devuelve el pedido a `Pendiente` con el
 * motivo a la vista para que el comprador pueda subir otro comprobante.
 *
 * Las dos operaciones bloquean la fila y exigen el estado `Pendiente`: un
 * comprobante ya revisado no se puede aprobar ni rechazar dos veces.
 */
class ConciliacionService
{
    public function __construct(
        private readonly VentaService $ventas,
        private readonly AuditoriaService $auditoria,
        private readonly NotificacionPedidoService $notificaciones,
    ) {}

    /**
     * @throws DomainException si el comprobante ya fue revisado o el pedido no lo admite
     */
    public function aprobar(ComprobantePago $comprobante, int $userId): ComprobantePago
    {
        $aprobado = DB::transaction(function () use ($comprobante, $userId): ComprobantePago {
            $bloqueado = ComprobantePago::whereKey($comprobante->id)->lockForUpdate()->firstOrFail();

            $this->exigirPendiente($bloqueado, 'aprobar');

            $venta = Venta::whereKey($bloqueado->venta_id)->lockForUpdate()->firstOrFail();

            if ($venta->estado !== 'Pendiente') {
                throw new DomainException(
                    'El pedido ya está '.mb_strtolower($venta->estado).': no hace falta aprobar el comprobante.'
                );
            }

            $bloqueado->update([
                'estado' => ComprobantePago::APROBADO,
                'aprobado_por' => $userId,
                'aprobado_en' => now(),
                'motivo' => null,
            ]);

            // Mismo camino que «Marcar como pagado», con el método del plan B:
            // estado del pedido + ingreso + `Pago` para caja y reportes (T47).
            $this->ventas->pagarPedidoWeb(
                $venta,
                $userId,
                'Transferencia',
                'COMPROBANTE-'.$bloqueado->id
            );

            $this->auditoria->registrarConciliacionComprobante(
                $bloqueado,
                $userId,
                'aprobar_comprobante',
                [
                    'estado' => ComprobantePago::PENDIENTE,
                    'venta_estado' => 'Pendiente',
                ],
                [
                    'estado' => ComprobantePago::APROBADO,
                    'venta_estado' => 'Pagado',
                    'venta_id' => $venta->id,
                    'monto' => (string) $venta->total,
                ]
            );

            return $bloqueado->fresh();
        });

        // Fuera de la transacción: un SMTP lento no retiene el lock del pedido.
        $this->notificaciones->pagoAprobado(
            Venta::with('cliente')->findOrFail($aprobado->venta_id)
        );

        return $aprobado;
    }

    /**
     * Rechaza el comprobante y deja el pedido en `Pendiente` para un nuevo envío.
     *
     * @throws DomainException si el comprobante ya fue revisado, el motivo está
     *                         vacío o el pedido ya está resuelto
     */
    public function rechazar(ComprobantePago $comprobante, int $userId, string $motivo): ComprobantePago
    {
        $motivo = trim($motivo);

        if ($motivo === '') {
            throw new DomainException('Escribí el motivo del rechazo: el comprador lo va a leer.');
        }

        if (mb_strlen($motivo) > 255) {
            throw new DomainException('El motivo no puede superar los 255 caracteres.');
        }

        $rechazado = DB::transaction(function () use ($comprobante, $userId, $motivo): ComprobantePago {
            $bloqueado = ComprobantePago::whereKey($comprobante->id)->lockForUpdate()->firstOrFail();

            $this->exigirPendiente($bloqueado, 'rechazar');

            $venta = Venta::whereKey($bloqueado->venta_id)->lockForUpdate()->firstOrFail();

            if ($venta->estado === 'Pagado') {
                throw new DomainException('El pedido ya está pagado: el comprobante no se puede rechazar.');
            }

            if ($venta->estado === 'Cancelada') {
                throw new DomainException('El pedido está cancelado: el comprobante no se puede rechazar.');
            }

            $estadoVentaAntes = $venta->estado;

            $bloqueado->update([
                'estado' => ComprobantePago::RECHAZADO,
                'aprobado_por' => $userId,
                'aprobado_en' => now(),
                'motivo' => $motivo,
            ]);

            // Explícito: el pedido queda libre para un nuevo intento de pago.
            $venta->update(['estado' => 'Pendiente']);

            $this->auditoria->registrarConciliacionComprobante(
                $bloqueado,
                $userId,
                'rechazar_comprobante',
                [
                    'estado' => ComprobantePago::PENDIENTE,
                    'venta_estado' => $estadoVentaAntes,
                ],
                [
                    'estado' => ComprobantePago::RECHAZADO,
                    'venta_estado' => 'Pendiente',
                    'venta_id' => $venta->id,
                    'motivo' => $motivo,
                ]
            );

            return $bloqueado->fresh();
        });

        $this->notificaciones->pagoRechazado(
            Venta::with('cliente')->findOrFail($rechazado->venta_id),
            $motivo
        );

        return $rechazado;
    }

    /**
     * @throws DomainException
     */
    private function exigirPendiente(ComprobantePago $comprobante, string $accion): void
    {
        if ($comprobante->estaPendiente()) {
            return;
        }

        $legible = mb_strtolower($comprobante->estado);

        throw new DomainException(
            "Ese comprobante ya fue revisado ({$legible}): no se puede {$accion} dos veces."
        );
    }
}
