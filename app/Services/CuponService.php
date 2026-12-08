<?php

declare(strict_types=1);

namespace App\Services;

use App\Exceptions\DomainException;
use App\Models\Cupon;
use App\Support\Dinero;

/**
 * Reglas de cupones (HU-S3-08, T33/T34).
 *
 * Un cupón se valida antes de crear la venta y se consume dentro de la misma
 * transacción: si la venta falla, el uso no se gasta. El cupón nunca deja el
 * total en negativo.
 *
 * Convivencia con `DescuentoService` (T46): los canales son excluyentes. El
 * catálogo aplica cupón y no descuento por rol; el POS al revés. Por eso el
 * cupón es el único descuento de un pedido web.
 */
class CuponService
{
    /**
     * @throws DomainException si el código no existe, está inactivo, vencido o agotado
     */
    public function buscarVigente(string $codigo): Cupon
    {
        $normalizado = mb_strtoupper(trim($codigo));

        if ($normalizado === '') {
            throw new DomainException('Ingresá el código del cupón.');
        }

        $cupon = Cupon::query()->where('codigo', $normalizado)->first();

        if ($cupon === null || ! $cupon->activo) {
            throw new DomainException('El cupón no existe o ya no está activo.');
        }

        if ($cupon->vigente_desde !== null && now()->lt($cupon->vigente_desde)) {
            throw new DomainException('El cupón todavía no está vigente.');
        }

        if ($cupon->vigente_hasta !== null && now()->gt($cupon->vigente_hasta)) {
            throw new DomainException('Ese cupón venció.');
        }

        if ($cupon->estaAgotado()) {
            throw new DomainException('Ese cupón agotó sus usos.');
        }

        return $cupon;
    }

    /**
     * Descuento que corresponde al cupón sobre el subtotal del pedido.
     *
     * @throws DomainException si no se alcanza el monto mínimo o el cupón supera el total
     */
    public function descuentoPara(Cupon $cupon, float $subtotal): float
    {
        $minimo = (float) ($cupon->monto_minimo ?? 0);

        if ($minimo > 0 && $subtotal < $minimo) {
            throw new DomainException(
                'Ese cupón aplica desde '.Dinero::formatear($minimo).' de compra.'
            );
        }

        if ($cupon->tipo === Cupon::MONTO && (float) $cupon->valor > $subtotal) {
            throw new DomainException('El descuento del cupón supera el total del pedido.');
        }

        return $cupon->descuentoPara($subtotal);
    }

    /**
     * Valida el código y devuelve el descuento aplicable.
     *
     * @return array{cupon: Cupon, descuento: float}
     *
     * @throws DomainException
     */
    public function calcular(string $codigo, float $subtotal): array
    {
        $cupon = $this->buscarVigente($codigo);

        return [
            'cupon' => $cupon,
            'descuento' => $this->descuentoPara($cupon, $subtotal),
        ];
    }

    /**
     * Suma un uso con lock, sin pasar el máximo. Se llama dentro de la
     * transacción de la venta.
     *
     * @throws DomainException
     */
    public function consumir(Cupon $cupon): void
    {
        $bloqueado = Cupon::whereKey($cupon->id)->lockForUpdate()->firstOrFail();

        if ($bloqueado->estaAgotado()) {
            throw new DomainException('Ese cupón agotó sus usos.');
        }

        $bloqueado->increment('usos');
    }
}
