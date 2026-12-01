<?php

declare(strict_types=1);

namespace App\Support\Pagos;

use LogicException;

/**
 * Guard de configuración de pagos (T02).
 *
 * Un `PAGOS_MODO=simulado` que llegue a producción acreditaría pedidos sin
 * cobrar dinero real. Es preferible que el request falle a que la tienda cobre
 * de mentira, así que el arranque valida el modo y corta con una excepción.
 *
 * Los valores se reciben por parámetro para poder probar la regla sin cambiar
 * el entorno de la aplicación.
 */
final class EntornoPagos
{
    /** Modos soportados por `config/pagos.php`. */
    public const MODOS = ['simulado', 'produccion'];

    /**
     * @throws LogicException
     */
    public static function validar(string $entorno, string $modo): void
    {
        if (! in_array($modo, self::MODOS, true)) {
            throw new LogicException(
                "PAGOS_MODO={$modo} no es válido: usá 'simulado' o 'produccion'."
            );
        }

        if ($entorno === 'production' && $modo !== 'produccion') {
            throw new LogicException(
                'PAGOS_MODO=simulado no está permitido en producción: '
                .'acreditaría pedidos sin cobrar. Configurá PAGOS_MODO=produccion '
                .'y las claves del proveedor de pagos.'
            );
        }
    }

    /**
     * Aplica la regla a la configuración vigente.
     *
     * @throws LogicException
     */
    public static function validarConfiguracionActual(): void
    {
        self::validar(
            (string) app()->environment(),
            (string) config('pagos.modo')
        );
    }
}
