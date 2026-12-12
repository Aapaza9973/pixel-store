<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Venta;
use App\Support\Pagos\ReferenciaPedido;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

/**
 * Webhook de Stripe con firma `Stripe-Signature`.
 *
 * La firma se calcula con `time()` real: el controlador rechaza un `t` de más
 * de 5 minutos, así que un valor fijo haría caducar el test.
 */
class StripeWebhookTest extends TestCase
{
    use DatabaseTransactions;

    private const SECRETO = 'whsec_prueba_stripe';

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'pagos.modo' => 'produccion',
            'pagos.proveedor' => 'stripe',
            'pagos.stripe.secret_key' => 'sk_test_prueba',
            'pagos.stripe.moneda' => 'BOB',
            'pagos.stripe.webhook_secret' => self::SECRETO,
        ]);
    }

    public function test_un_checkout_pagado_y_firmado_acredita_el_pedido(): void
    {
        $venta = $this->crearPedido();

        $this->enviar($this->evento('evt_1', 'checkout.session.completed', $venta))
            ->assertOk()
            ->assertJson(['recibido' => true, 'acreditado' => true]);

        $this->assertSame('Pagado', $venta->fresh()->estado);
        $this->assertDatabaseHas('pagos', [
            'venta_id' => $venta->id,
            'metodo' => 'Tarjeta',
            'estado' => 'Completado',
            'referencia' => 'cs_test_1',
            'proveedor' => 'stripe',
            'estado_externo' => 'completed',
        ]);
        $this->assertDatabaseHas('ingresos', ['venta_id' => $venta->id]);
        $this->assertDatabaseHas('pago_eventos', [
            'proveedor' => 'stripe',
            'evento_id' => 'evt_1',
        ]);
    }

    public function test_el_reintento_del_mismo_evento_no_acredita_dos_veces(): void
    {
        $venta = $this->crearPedido();
        $evento = $this->evento('evt_reintento', 'checkout.session.completed', $venta);

        $this->enviar($evento)->assertOk()->assertJson(['acreditado' => true]);
        $this->enviar($evento)->assertOk()->assertJson(['duplicado' => true]);

        $this->assertSame(1, $venta->fresh()->pagos()->count());
        $this->assertDatabaseCount('pago_eventos', 1);
    }

    public function test_una_firma_invalida_no_toca_el_pedido(): void
    {
        $venta = $this->crearPedido();

        $this->enviar(
            $this->evento('evt_firma', 'checkout.session.completed', $venta),
            'whsec_otro'
        )->assertStatus(401)->assertJson(['error' => 'firma_invalida']);

        $this->assertSame('Pendiente', $venta->fresh()->estado);
        $this->assertDatabaseCount('pago_eventos', 0);
    }

    public function test_un_evento_viejo_se_rechaza_aunque_la_firma_sea_correcta(): void
    {
        $venta = $this->crearPedido();

        $this->enviar(
            $this->evento('evt_viejo', 'checkout.session.completed', $venta),
            self::SECRETO,
            time() - 600
        )->assertStatus(401);

        $this->assertSame('Pendiente', $venta->fresh()->estado);
    }

    public function test_sin_secreto_configurado_no_se_acredita_nada(): void
    {
        config(['pagos.stripe.webhook_secret' => '']);

        $venta = $this->crearPedido();

        $this->enviar($this->evento('evt_sin_secreto', 'checkout.session.completed', $venta))
            ->assertStatus(503);

        $this->assertSame('Pendiente', $venta->fresh()->estado);
    }

    public function test_un_checkout_completo_pero_sin_pagar_no_acredita(): void
    {
        $venta = $this->crearPedido();

        $this->enviar($this->evento('evt_unpaid', 'checkout.session.completed', $venta, [
            'payment_status' => 'unpaid',
        ]))
            ->assertOk()
            ->assertJson(['acreditado' => false, 'motivo' => 'pago_no_confirmado']);

        $this->assertSame('Pendiente', $venta->fresh()->estado);
        $this->assertDatabaseCount('pagos', 0);
    }

    public function test_un_monto_distinto_no_acredita_el_pedido(): void
    {
        $venta = $this->crearPedido();

        $this->enviar($this->evento('evt_monto', 'checkout.session.completed', $venta, [
            'amount_total' => 100, // Bs 1,00 sobre un pedido de Bs 100,00
        ]))
            ->assertOk()
            ->assertJson(['acreditado' => false, 'motivo' => 'monto_no_coincide']);

        $this->assertSame('Pendiente', $venta->fresh()->estado);
        $this->assertDatabaseCount('pagos', 0);
        $this->assertDatabaseHas('pago_eventos', ['evento_id' => 'evt_monto']);
    }

    public function test_una_moneda_distinta_no_acredita_el_pedido(): void
    {
        $venta = $this->crearPedido();

        $this->enviar($this->evento('evt_moneda', 'checkout.session.completed', $venta, [
            'currency' => 'usd',
        ]))
            ->assertOk()
            ->assertJson(['acreditado' => false, 'motivo' => 'moneda_no_coincide']);

        $this->assertSame('Pendiente', $venta->fresh()->estado);
        $this->assertDatabaseCount('pagos', 0);
    }

    public function test_un_evento_que_no_confirma_cobro_se_registra_y_se_ignora(): void
    {
        $venta = $this->crearPedido();

        $this->enviar($this->evento('evt_expirado', 'checkout.session.expired', $venta, [
            'status' => 'expired',
            'payment_status' => 'unpaid',
        ]))
            ->assertOk()
            ->assertJson(['ignorado' => 'checkout.session.expired']);

        $this->assertSame('Pendiente', $venta->fresh()->estado);
        $this->assertDatabaseHas('pago_eventos', ['evento_id' => 'evt_expirado']);
    }

    public function test_una_referencia_ajena_se_ignora(): void
    {
        $venta = $this->crearPedido();

        $this->enviar($this->evento('evt_ajeno', 'checkout.session.completed', $venta, [
            'client_reference_id' => 'otro-comercio',
            'metadata' => [],
        ]))
            ->assertOk()
            ->assertJson(['acreditado' => false, 'motivo' => 'pedido_desconocido']);

        $this->assertSame('Pendiente', $venta->fresh()->estado);
    }

    public function test_un_pedido_cancelado_no_se_revive_desde_el_webhook(): void
    {
        $venta = $this->crearPedido('Cancelada');

        $this->enviar($this->evento('evt_cancelado', 'checkout.session.completed', $venta))
            ->assertOk()
            ->assertJson(['acreditado' => false, 'motivo' => 'pedido_no_pendiente']);

        $this->assertSame('Cancelada', $venta->fresh()->estado);
        $this->assertDatabaseCount('pagos', 0);
    }

    /**
     * @param  array<string, mixed>  $sobrescribir
     * @return array<string, mixed>
     */
    private function evento(string $id, string $tipo, Venta $venta, array $sobrescribir = []): array
    {
        return [
            'id' => $id,
            'object' => 'event',
            'type' => $tipo,
            'data' => [
                'object' => array_merge([
                    'id' => 'cs_test_1',
                    'object' => 'checkout.session',
                    'status' => 'complete',
                    'payment_status' => 'paid',
                    'amount_total' => (int) round((float) $venta->total * 100),
                    'currency' => 'bob',
                    'client_reference_id' => ReferenciaPedido::para($venta->id),
                    'metadata' => ['venta_id' => (string) $venta->id],
                ], $sobrescribir),
            ],
        ];
    }

    /**
     * @param  array<string, mixed>  $evento
     */
    private function enviar(array $evento, string $secreto = self::SECRETO, ?int $marca = null): TestResponse
    {
        $crudo = (string) json_encode($evento, JSON_UNESCAPED_SLASHES);
        $t = $marca ?? time();

        return $this->call(
            'POST',
            route('pagos.stripe.webhook'),
            [],
            [],
            [],
            [
                'CONTENT_TYPE' => 'application/json',
                'HTTP_ACCEPT' => 'application/json',
                'HTTP_STRIPE_SIGNATURE' => "t={$t},v1=".hash_hmac('sha256', $t.'.'.$crudo, $secreto),
            ],
            $crudo
        );
    }

    private function crearPedido(string $estado = 'Pendiente'): Venta
    {
        return Venta::create([
            'fecha' => now(),
            'total' => 100,
            'descuento' => 0,
            'descuento_porcentaje' => 0,
            'puntos_canjeados' => 0,
            'estado' => $estado,
            'origen' => 'web',
            'token_confirmacion' => bin2hex(random_bytes(24)),
        ]);
    }
}
