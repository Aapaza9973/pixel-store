<?php

declare(strict_types=1);

namespace App\Support\Pagos;

/**
 * Estado de un checkout consultado a PagosYa (`get-checkout-status`).
 *
 * El contrato devuelve `pending` · `processing` · `completed` · `expired` ·
 * `failed` · `cancelled`, y **solo `completed` acredita** un pedido. La consulta
 * no cobra ni acredita nada por sí sola: informa lo que el proveedor sabe del
 * checkout, con su monto y moneda, para que la conciliación decida.
 *
 * Un estado fuera del contrato se conserva tal cual pero no acredita
 * ({@see esConocido()}): una respuesta que no entendemos nunca salda una venta.
 */
final class EstadoCheckout
{
    public const PENDIENTE = 'pending';

    public const PROCESANDO = 'processing';

    public const COMPLETADO = 'completed';

    public const EXPIRADO = 'expired';

    public const FALLIDO = 'failed';

    public const CANCELADO = 'cancelled';

    /** Estados definidos en el contrato del proveedor. */
    public const ESTADOS = [
        self::PENDIENTE,
        self::PROCESANDO,
        self::COMPLETADO,
        self::EXPIRADO,
        self::FALLIDO,
        self::CANCELADO,
    ];

    /** Estados terminales: el checkout ya no cambia sin crear uno nuevo. */
    private const FINALES = [
        self::COMPLETADO,
        self::EXPIRADO,
        self::FALLIDO,
        self::CANCELADO,
    ];

    /**
     * @param  array<string, mixed>  $crudo  respuesta original, para log y auditoría
     */
    private function __construct(
        public readonly string $checkoutId,
        public readonly string $estado,
        public readonly ?float $monto,
        public readonly string $moneda,
        public readonly ?string $orderId,
        public readonly array $crudo,
    ) {}

    /**
     * Normaliza la respuesta del proveedor: acepta `status` en la raíz o dentro
     * de `data`, igual que el webhook.
     *
     * @param  array<string, mixed>  $respuesta
     */
    public static function desdeRespuesta(array $respuesta, string $checkoutId): self
    {
        $datos = is_array($respuesta['data'] ?? null) ? $respuesta['data'] : $respuesta;

        $monto = $datos['amount'] ?? null;
        $orderId = trim((string) ($datos['order_id'] ?? ''));

        return new self(
            checkoutId: trim((string) ($datos['checkout_id'] ?? '')) ?: $checkoutId,
            estado: strtolower(trim((string) ($datos['status'] ?? $datos['estado'] ?? ''))),
            monto: is_numeric($monto) ? round((float) $monto, 2) : null,
            moneda: strtoupper(trim((string) ($datos['currency'] ?? ''))),
            orderId: $orderId !== '' ? $orderId : null,
            crudo: $respuesta,
        );
    }

    /** Solo `completed` habilita acreditar el pedido. */
    public function acredita(): bool
    {
        return $this->estado === self::COMPLETADO;
    }

    /** El checkout ya no puede cambiar de estado sin uno nuevo. */
    public function esFinal(): bool
    {
        return in_array($this->estado, self::FINALES, true);
    }

    /** El proveedor devolvió un estado que el contrato contempla. */
    public function esConocido(): bool
    {
        return in_array($this->estado, self::ESTADOS, true);
    }
}
