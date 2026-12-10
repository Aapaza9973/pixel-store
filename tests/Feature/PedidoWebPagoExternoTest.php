<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Pago;
use App\Models\User;
use App\Models\Venta;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

/**
 * T02 — cobro en línea en el detalle del pedido web.
 *
 * El operador necesita ver con qué proveedor se cobró, cuál es la referencia
 * externa y qué estado informó la pasarela, sobre todo cuando el banco confirma
 * y el webhook no llega: ahí la conciliación es manual.
 */
class PedidoWebPagoExternoTest extends TestCase
{
    use DatabaseTransactions;

    private User $admin;

    private Venta $venta;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RoleSeeder::class);

        $this->admin = User::where('email', 'admin@pixelstore.com')->firstOrFail();
        $this->venta = Venta::create([
            'fecha' => now(),
            'total' => 250,
            'descuento' => 0,
            'descuento_porcentaje' => 0,
            'puntos_canjeados' => 0,
            'estado' => 'Pendiente',
            'origen' => 'web',
            'token_confirmacion' => bin2hex(random_bytes(24)),
        ]);
    }

    public function test_el_detalle_muestra_proveedor_referencia_y_estado_externo(): void
    {
        $this->pago(['estado_externo' => 'pending']);

        $this->actingAs($this->admin)
            ->get(route('admin.pedidos-web.show', $this->venta))
            ->assertOk()
            ->assertSee('Cobro en línea')
            ->assertSee('Estado en el proveedor')
            ->assertSee('pagosya')
            ->assertSee('chk_1')
            ->assertSee('pending');
    }

    public function test_avisa_cuando_el_banco_confirmo_sin_webhook(): void
    {
        $this->pago(['estado_externo' => 'completed']);

        $this->actingAs($this->admin)
            ->get(route('admin.pedidos-web.show', $this->venta))
            ->assertOk()
            ->assertSee('Banco confirmó, webhook pendiente')
            ->assertSee('Marcar como pagado');
    }

    public function test_un_pago_acreditado_no_muestra_el_aviso(): void
    {
        $this->venta->update(['estado' => 'Pagado']);
        $this->pago(['estado' => 'Completado', 'estado_externo' => 'completed']);

        $this->actingAs($this->admin)
            ->get(route('admin.pedidos-web.show', $this->venta))
            ->assertOk()
            ->assertSee('pagosya')
            ->assertDontSee('Banco confirmó, webhook pendiente');
    }

    public function test_un_pago_sin_pasarela_no_muestra_el_bloque(): void
    {
        $this->pago(['proveedor' => null, 'referencia' => 'COMPROBANTE-1', 'metodo' => 'Transferencia']);

        $this->actingAs($this->admin)
            ->get(route('admin.pedidos-web.show', $this->venta))
            ->assertOk()
            ->assertDontSee('Cobro en línea');
    }

    /**
     * @param  array<string, mixed>  $sobrescribir
     */
    private function pago(array $sobrescribir = []): Pago
    {
        return Pago::create(array_merge([
            'venta_id' => $this->venta->id,
            'monto' => $this->venta->total,
            'metodo' => 'QR',
            'estado' => 'Pendiente',
            'referencia' => 'chk_1',
            'proveedor' => 'pagosya',
            'estado_externo' => 'pending',
        ], $sobrescribir));
    }
}
