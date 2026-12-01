<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * T44: bitácora de webhooks de pago.
 *
 * Guarda cada evento recibido con su `evento_id` del proveedor. El UNIQUE
 * `(proveedor, evento_id)` es la defensa contra el reintento: si PagosYa
 * reenvía el mismo `checkout.completed`, el INSERT falla y el pedido no se
 * acredita dos veces.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('pago_eventos')) {
            return;
        }

        Schema::create('pago_eventos', function (Blueprint $table) {
            $table->id();
            $table->string('proveedor', 40);
            $table->string('evento_id', 120);
            $table->string('tipo', 60)->nullable();
            $table->json('payload')->nullable();
            $table->timestamp('procesado_at')->nullable();
            $table->timestamps();

            $table->unique(['proveedor', 'evento_id'], 'pago_eventos_proveedor_evento_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pago_eventos');
    }
};
