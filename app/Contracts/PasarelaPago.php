<?php

declare(strict_types=1);

namespace App\Contracts;

use App\Exceptions\DomainException;
use App\Models\Venta;
use App\Support\Pagos\EstadoCheckout;

/**
 * Borde de cobro en línea.
 *
 * Los controladores dependen de este contrato, no de un proveedor concreto. Así
 * se puede cambiar de pasarela, o inyectar un doble en un test, sin tocar las
 * vistas ni las rutas. Implementaciones: {@see \App\Services\PagosYaService}
 * (QR) y {@see \App\Services\StripeService} (tarjeta).
 *
 * Regla del contrato: el navegador nunca recibe credenciales del proveedor. El
 * checkout se crea desde el servidor y solo se entrega la URL de redirección.
 */
interface PasarelaPago
{
    /**
     * Identificador que se guarda en `pagos.proveedor` y `pago_eventos`.
     */
    public function proveedor(): string;

    /**
     * Método de pago con el que se registra el cobro: un valor de
     * `pagos.metodo` (Efectivo, Tarjeta, Transferencia, QR u Otro).
     */
    public function metodo(): string;

    /**
     * Nombre del proveedor para el comprador ("PagosYa", "Stripe").
     */
    public function nombre(): string;

    /**
     * Crea el checkout del pedido y devuelve la URL de redirección con su
     * identificador. El identificador se guarda como `referencia` del pago:
     * es lo único que permite consultar el estado después.
     *
     * @return array{checkout_url: string, checkout_id: string}
     *
     * @throws DomainException si el cobro no está configurado o el proveedor no
     *                         responde con un checkout utilizable
     */
    public function crearCheckout(Venta $venta, string $token): array;

    /**
     * Consulta el estado de un checkout. No acredita nada: devuelve el estado
     * con su monto y moneda para que quien llama decida.
     *
     * @throws DomainException si falta configuración, el proveedor no responde
     *                         o responde con un error
     */
    public function consultarEstado(string $checkoutId): EstadoCheckout;
}
