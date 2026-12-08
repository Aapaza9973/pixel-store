<?php

declare(strict_types=1);

namespace App\Services;

use App\Exceptions\DomainException;
use App\Models\TarifaEnvio;

/**
 * Costo de envío del checkout (T20/T45).
 *
 * Retiro en tienda siempre cuesta 0. Delivery toma la tarifa activa: primero
 * una tarifa por zona que coincida con la dirección, después la fija, después
 * `gratis_desde`. Sin tarifa configurada el delivery se bloquea con un mensaje
 * claro en vez de cobrar 0 por error.
 */
class EnvioService
{
    public const RETIRO = 'retiro';

    public const DELIVERY = 'delivery';

    public const TIPOS_ENTREGA = [self::RETIRO, self::DELIVERY];

    /**
     * @throws DomainException si el delivery no tiene tarifa configurada
     */
    public function costo(string $tipoEntrega, ?string $direccion, float $subtotal): float
    {
        if ($tipoEntrega === self::RETIRO) {
            return 0.0;
        }

        if ($tipoEntrega !== self::DELIVERY) {
            throw new DomainException('Elegí retiro en tienda o delivery para tu pedido.');
        }

        return $this->tarifaPara($direccion)->costoPara($subtotal);
    }

    /**
     * @throws DomainException si no hay ninguna tarifa activa
     */
    public function tarifaPara(?string $direccion): TarifaEnvio
    {
        $tarifas = TarifaEnvio::query()->activas()->orderBy('id')->get();

        if ($tarifas->isEmpty()) {
            throw new DomainException(
                'El delivery no está disponible por ahora: elegí retiro en tienda o escribinos.'
            );
        }

        if (is_string($direccion) && trim($direccion) !== '') {
            $normalizada = mb_strtolower($direccion);

            $porZona = $tarifas->first(function (TarifaEnvio $tarifa) use ($normalizada): bool {
                return $tarifa->tipo === TarifaEnvio::ZONA
                    && is_string($tarifa->zona)
                    && $tarifa->zona !== ''
                    && str_contains($normalizada, mb_strtolower($tarifa->zona));
            });

            if ($porZona !== null) {
                return $porZona;
            }
        }

        return $tarifas->firstWhere('tipo', TarifaEnvio::FIJA)
            ?? $tarifas->firstWhere('tipo', TarifaEnvio::GRATIS_DESDE)
            ?? $tarifas->first();
    }

    /**
     * Datos para mostrar el delivery en el checkout sin bloquear la página.
     *
     * @return array{costo: float|null, gratis_desde: float|null}
     */
    public function cotizacionParaCheckout(): array
    {
        if (! TarifaEnvio::query()->activas()->exists()) {
            return ['costo' => null, 'gratis_desde' => null];
        }

        $tarifa = $this->tarifaPara(null);

        return [
            'costo' => (float) $tarifa->monto,
            'gratis_desde' => $tarifa->tipo === TarifaEnvio::GRATIS_DESDE && $tarifa->monto_minimo !== null
                ? (float) $tarifa->monto_minimo
                : null,
        ];
    }
}
