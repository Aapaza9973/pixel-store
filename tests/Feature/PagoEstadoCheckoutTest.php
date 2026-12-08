<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Exceptions\DomainException;
use App\Services\PagosYaService;
use App\Support\Pagos\EstadoCheckout;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/**
 * T03 — consulta de estado del checkout (`get-checkout-status`).
 *
 * La consulta no cobra ni acredita: solo informa el estado del proveedor con su
 * monto y moneda. Lo que se prueba acá es que el estado se normalize bien, que
 * solo `completed` acredite y que ningún fallo del proveedor se confunda con un
 * pago aprobado.
 */
class PagoEstadoCheckoutTest extends TestCase
{
    private const URL_ESTADO = 'https://sandbox.pagosya.test/functions/v1/get-checkout-status';

    /** El endpoint se llama con `?checkout_id=…`, así que el stub usa comodín. */
    private const STUB_ESTADO = self::URL_ESTADO.'*';

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'pagos.modo' => 'produccion',
            'pagos.proveedor' => 'pagosya',
            'pagos.pagosya.ambiente' => 'sandbox',
            'pagos.pagosya.api_key' => 'sk_test_prueba',
            'pagos.pagosya.moneda' => 'BOB',
            'pagos.pagosya.urls.estado' => self::URL_ESTADO,
        ]);
    }

    public function test_un_checkout_completado_acredita_y_devuelve_monto_moneda_y_order_id(): void
    {
        Http::fake([
            self::STUB_ESTADO => Http::response([
                'checkout_id' => 'chk_1',
                'order_id' => 'pixel-pedido-7',
                'status' => 'completed',
                'amount' => 100.5,
                'currency' => 'bob',
            ]),
        ]);

        $estado = $this->servicio()->consultarEstado('chk_1');

        $this->assertTrue($estado->acredita());
        $this->assertTrue($estado->esFinal());
        $this->assertTrue($estado->esConocido());
        $this->assertSame(EstadoCheckout::COMPLETADO, $estado->estado);
        $this->assertSame('chk_1', $estado->checkoutId);
        $this->assertSame('pixel-pedido-7', $estado->orderId);
        $this->assertSame(100.5, $estado->monto);
        $this->assertSame('BOB', $estado->moneda);

        Http::assertSent(function (Request $request): bool {
            return $request->url() === self::URL_ESTADO.'?checkout_id=chk_1'
                && $request->method() === 'GET'
                && $request->hasHeader('Authorization', 'Bearer sk_test_prueba')
                && $request['checkout_id'] === 'chk_1';
        });
    }

    public function test_un_checkout_pendiente_no_acredita_ni_es_final(): void
    {
        $this->fingirEstado('pending');

        $estado = $this->servicio()->consultarEstado('chk_pendiente');

        $this->assertFalse($estado->acredita());
        $this->assertFalse($estado->esFinal());
        $this->assertTrue($estado->esConocido());
    }

    public function test_un_checkout_en_proceso_no_acredita(): void
    {
        $this->fingirEstado('processing');

        $estado = $this->servicio()->consultarEstado('chk_proceso');

        $this->assertFalse($estado->acredita());
        $this->assertFalse($estado->esFinal());
    }

    public function test_los_estados_terminales_sin_pago_no_acreditan(): void
    {
        $estadoProveedor = 'expired';

        Http::fake([
            self::STUB_ESTADO => function () use (&$estadoProveedor): mixed {
                return Http::response([
                    'checkout_id' => 'chk_1',
                    'status' => $estadoProveedor,
                    'amount' => 100,
                    'currency' => 'BOB',
                ]);
            },
        ]);

        foreach (['expired', 'failed', 'cancelled'] as $valor) {
            $estadoProveedor = $valor;

            $estado = $this->servicio()->consultarEstado('chk_'.$valor);

            $this->assertFalse($estado->acredita(), "El estado {$valor} no debe acreditar.");
            $this->assertTrue($estado->esFinal(), "El estado {$valor} es terminal.");
            $this->assertSame($valor, $estado->estado);
        }
    }

    public function test_acepta_el_estado_dentro_de_la_clave_data(): void
    {
        Http::fake([
            self::STUB_ESTADO => Http::response([
                'data' => [
                    'checkout_id' => 'chk_data',
                    'status' => 'completed',
                    'amount' => 2500,
                    'currency' => 'BOB',
                ],
            ]),
        ]);

        $estado = $this->servicio()->consultarEstado('chk_data');

        $this->assertTrue($estado->acredita());
        $this->assertSame(2500.0, $estado->monto);
        $this->assertSame('BOB', $estado->moneda);
    }

    public function test_un_estado_fuera_del_contrato_no_acredita_ni_se_considera_conocido(): void
    {
        $this->fingirEstado('reversed_by_bank');

        $estado = $this->servicio()->consultarEstado('chk_raro');

        $this->assertFalse($estado->acredita());
        $this->assertFalse($estado->esFinal());
        $this->assertFalse($estado->esConocido());
        $this->assertSame('reversed_by_bank', $estado->estado);
    }

    public function test_una_respuesta_sin_monto_deja_el_monto_en_null(): void
    {
        Http::fake([
            self::STUB_ESTADO => Http::response([
                'checkout_id' => 'chk_sin_monto',
                'status' => 'completed',
            ]),
        ]);

        $estado = $this->servicio()->consultarEstado('chk_sin_monto');

        $this->assertTrue($estado->acredita());
        $this->assertNull($estado->monto);
        $this->assertNull($estado->orderId);
    }

    public function test_sin_api_key_no_consulta_al_proveedor(): void
    {
        config(['pagos.pagosya.api_key' => '']);
        Http::fake();

        $this->expectException(DomainException::class);
        $this->expectExceptionMessage('El pago en línea no está disponible');

        try {
            $this->servicio()->consultarEstado('chk_1');
        } finally {
            Http::assertNothingSent();
        }
    }

    public function test_un_identificador_vacio_no_consulta_al_proveedor(): void
    {
        Http::fake();

        $this->expectException(DomainException::class);
        $this->expectExceptionMessage('falta el identificador del checkout');

        try {
            $this->servicio()->consultarEstado('   ');
        } finally {
            Http::assertNothingSent();
        }
    }

    public function test_un_error_del_proveedor_se_traduce_en_mensaje_al_usuario(): void
    {
        Http::fake([
            self::STUB_ESTADO => Http::response(['error' => 'BILLING_STATUS_UNAVAILABLE'], 503),
        ]);

        $this->expectException(DomainException::class);
        $this->expectExceptionMessage('No pudimos consultar el estado del pago');

        $this->servicio()->consultarEstado('chk_1');
    }

    public function test_el_limite_de_consultas_pide_esperar(): void
    {
        Http::fake([
            self::STUB_ESTADO => Http::response(['error' => 'RATE_LIMITED'], 429, ['Retry-After' => '30']),
        ]);

        $this->expectException(DomainException::class);
        $this->expectExceptionMessage('La pasarela nos pidió esperar unos segundos');

        $this->servicio()->consultarEstado('chk_1');
    }

    public function test_un_checkout_inexistente_no_se_confunde_con_un_pago(): void
    {
        Http::fake([
            self::STUB_ESTADO => Http::response(['error' => 'CHECKOUT_NOT_FOUND'], 404),
        ]);

        $this->expectException(DomainException::class);
        $this->expectExceptionMessage('La pasarela no reconoce ese checkout');

        $this->servicio()->consultarEstado('chk_no_existe');
    }

    public function test_si_el_proveedor_no_responde_avisa_al_usuario(): void
    {
        Http::fake(function (): void {
            throw new ConnectionException('cURL error 28: timed out');
        });

        $this->expectException(DomainException::class);
        $this->expectExceptionMessage('No pudimos conectar con la pasarela de pago');

        $this->servicio()->consultarEstado('chk_1');
    }

    private function servicio(): PagosYaService
    {
        return app(PagosYaService::class);
    }

    private function fingirEstado(string $estado): void
    {
        Http::fake([
            self::STUB_ESTADO => Http::response([
                'checkout_id' => 'chk_1',
                'status' => $estado,
                'amount' => 100,
                'currency' => 'BOB',
            ]),
        ]);
    }
}
