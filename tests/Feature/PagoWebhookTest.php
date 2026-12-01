<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Venta;
use App\Support\Pagos\ReferenciaPedido;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class PagoWebhookTest extends TestCase
{
    use DatabaseTransactions;

    private const SECRETO = 'whsec_prueba_t44';

    protected function setUp(): void
    {
        parent::setUp();

        config(['pagos.pagosya.webhook_secret' => self::SECRETO]);
    }

    public function test_un_checkout_completado_y_firmado_acredita_el_pedido(): void
    {
        $venta = $this->crearPedido();

        $this->enviar($this->evento('evt_completado', 'checkout.completed', $venta))
            ->assertOk()
            ->assertJson(['recibido' => true, 'acreditado' => true]);

        $this->assertSame('Pagado', $venta->fresh()->estado);
        $this->assertDatabaseHas('pagos', [
            'venta_id' => $venta->id,
            'metodo' => 'QR',
            'estado' => 'Completado',
            'referencia' => 'chk_test_1',
        ]);
        $this->assertDatabaseHas('ingresos', ['venta_id' => $venta->id]);
        $this->assertDatabaseHas('pago_eventos', [
            'proveedor' => 'pagosya',
            'evento_id' => 'evt_completado',
        ]);
    }

    public function test_el_reintento_del_mismo_evento_no_acredita_dos_veces(): void
    {
        $venta = $this->crearPedido();
        $evento = $this->evento('evt_reintento', 'checkout.completed', $venta);

        $this->enviar($evento)->assertOk()->assertJson(['acreditado' => true]);
        $this->enviar($evento)->assertOk()->assertJson(['duplicado' => true]);

        $this->assertSame(1, $venta->fresh()->pagos()->count());
        $this->assertDatabaseCount('pago_eventos', 1);
    }

    public function test_una_firma_invalida_no_toca_el_pedido(): void
    {
        $venta = $this->crearPedido();

        $this->enviar($this->evento('evt_firma', 'checkout.completed', $venta), 'otro-secreto')
            ->assertStatus(401)
            ->assertJson(['error' => 'firma_invalida']);

        $this->assertSame('Pendiente', $venta->fresh()->estado);
        $this->assertDatabaseCount('pago_eventos', 0);
    }

    public function test_un_evento_que_no_es_completed_se_registra_y_se_ignora(): void
    {
        $venta = $this->crearPedido();

        $this->enviar($this->evento('evt_pendiente', 'checkout.pending', $venta))
            ->assertOk()
            ->assertJson(['ignorado' => 'checkout.pending']);

        $this->assertSame('Pendiente', $venta->fresh()->estado);
        $this->assertDatabaseHas('pago_eventos', ['evento_id' => 'evt_pendiente']);
    }

    public function test_un_cuerpo_que_no_es_json_firmado_responde_400(): void
    {
        $this->enviarCrudo('esto-no-es-json')
            ->assertStatus(400)
            ->assertJson(['error' => 'cuerpo_invalido']);
    }

    public function test_sin_secreto_configurado_no_se_acredita_nada(): void
    {
        config(['pagos.pagosya.webhook_secret' => '']);

        $venta = $this->crearPedido();

        $this->enviar($this->evento('evt_sin_secreto', 'checkout.completed', $venta))
            ->assertStatus(503);

        $this->assertSame('Pendiente', $venta->fresh()->estado);
    }

    public function test_un_order_id_ajeno_se_ignora(): void
    {
        $venta = $this->crearPedido();

        $this->enviar([
            'id' => 'evt_ajeno',
            'type' => 'checkout.completed',
            'data' => ['checkout_id' => 'chk_ajeno', 'order_id' => 'orden-de-otro-comercio'],
        ])
            ->assertOk()
            ->assertJson(['acreditado' => false, 'motivo' => 'order_id_desconocido']);

        $this->assertSame('Pendiente', $venta->fresh()->estado);
    }

    public function test_un_pedido_cancelado_no_se_revive_desde_el_webhook(): void
    {
        $venta = $this->crearPedido('Cancelada');

        $this->enviar($this->evento('evt_cancelado', 'checkout.completed', $venta))
            ->assertOk()
            ->assertJson(['acreditado' => false, 'motivo' => 'pedido_no_pendiente']);

        $this->assertSame('Cancelada', $venta->fresh()->estado);
        $this->assertDatabaseCount('pagos', 0);
    }

    public function test_un_monto_distinto_no_acredita_el_pedido(): void
    {
        $venta = $this->crearPedido();

        $this->enviar($this->evento('evt_monto', 'checkout.completed', $venta, ['amount' => 99.99]))
            ->assertOk()
            ->assertJson(['acreditado' => false, 'motivo' => 'monto_no_coincide']);

        $this->assertSame('Pendiente', $venta->fresh()->estado);
        $this->assertDatabaseCount('pagos', 0);
        // El evento queda registrado: el desvío se revisa a mano.
        $this->assertDatabaseHas('pago_eventos', ['evento_id' => 'evt_monto']);
    }

    public function test_un_evento_sin_monto_no_acredita_el_pedido(): void
    {
        $venta = $this->crearPedido();

        $this->enviar($this->evento('evt_sin_monto', 'checkout.completed', $venta, ['amount' => null]))
            ->assertOk()
            ->assertJson(['acreditado' => false, 'motivo' => 'monto_no_coincide']);

        $this->assertSame('Pendiente', $venta->fresh()->estado);
    }

    public function test_una_moneda_distinta_no_acredita_el_pedido(): void
    {
        $venta = $this->crearPedido();

        $this->enviar($this->evento('evt_moneda', 'checkout.completed', $venta, ['currency' => 'USD']))
            ->assertOk()
            ->assertJson(['acreditado' => false, 'motivo' => 'moneda_no_coincide']);

        $this->assertSame('Pendiente', $venta->fresh()->estado);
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
            'type' => $tipo,
            'data' => array_merge([
                'checkout_id' => 'chk_test_1',
                'order_id' => ReferenciaPedido::para($venta->id),
                'status' => 'completed',
                'amount' => (float) $venta->total,
                'currency' => 'BOB',
            ], $sobrescribir),
        ];
    }

    /**
     * @param  array<string, mixed>  $evento
     */
    private function enviar(array $evento, string $secreto = self::SECRETO): TestResponse
    {
        return $this->enviarCrudo(
            (string) json_encode($evento, JSON_UNESCAPED_SLASHES),
            $secreto
        );
    }

    private function enviarCrudo(string $crudo, string $secreto = self::SECRETO): TestResponse
    {
        return $this->call(
            'POST',
            route('pagos.pagosya.webhook'),
            [],
            [],
            [],
            [
                'CONTENT_TYPE' => 'application/json',
                'HTTP_ACCEPT' => 'application/json',
                'HTTP_X_PAGOSYA_SIGNATURE' => hash_hmac('sha256', $crudo, $secreto),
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
