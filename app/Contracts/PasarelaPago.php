<?php

declare(strict_types=1);

namespace App\Contracts;

use App\Exceptions\DomainException;
use App\Models\Venta;
use App\Services\PagosYaService;
use App\Services\StripeService;
use App\Support\Pagos\EstadoCheckout;

/**
 * Borde de cobro en línea.
 *
 * Los controladores dependen de este contrato, no de un proveedor concreto. Así
 * se puede cambiar de pasarela, o inyectar un doble en un test, sin tocar las
 * vistas ni las rutas. Implementaciones: {@see PagosYaService}
 * (QR) y {@see StripeService} (tarjeta).
 *
 * Regla del contrato: el navegador nunca recibe credenciales del proveedor. El
 * checkout se crea desde el servidor y solo se entrega la URL de redirección (o
 * el QR del checkout, cuando el proveedor no da URL).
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
     * Crea el checkout del pedido y devuelve su identificador. El identificador
     * se guarda como `referencia` del pago: es lo único que permite consultar el
     * estado después.
     *
     * `checkout_url` puede venir vacía: el sandbox de PagosYa no devuelve URL y
     * entrega el QR en su lugar (dentro de `qr`). Quien llama redirige solo si
     * hay URL; si no, muestra el QR.
     *
     * @return array{
     *     checkout_url: string,
     *     checkout_id: string,
     *     qr: array{imagen: ?string, codigo: ?string, aviso: ?string}|null
     * }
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
