<?php

declare(strict_types=1);

namespace App\Support\Pagos;

/**
 * `order_id` que viaja a PagosYa y vuelve en el webhook.
 *
 * PagosYa acepta `[A-Za-z0-9._-]` hasta 120 caracteres. El id de la venta va
 * prefijado para que un `order_id` ajeno (o inventado) nunca se confunda con un
 * pedido nuestro: si no cumple el formato, el webhook lo ignora.
 */
final class ReferenciaPedido
{
    private const PREFIJO = 'pixel-pedido-';

    public static function para(int $ventaId): string
    {
        return self::PREFIJO.$ventaId;
    }

    public static function ventaId(string $orderId): ?int
    {
        $patron = '/^'.preg_quote(self::PREFIJO, '/').'(\d{1,18})$/';

        if (preg_match($patron, $orderId, $coincidencias) !== 1) {
            return null;
        }

        return (int) $coincidencias[1];
    }
}
