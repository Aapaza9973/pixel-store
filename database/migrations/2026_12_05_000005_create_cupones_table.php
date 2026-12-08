<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Cupones del catálogo (T33).
 *
 * `tipo`: porcentaje (valor = %) o monto (valor = Bs). Los usos se cuentan solo
 * cuando la venta queda confirmada, dentro de la transacción del pedido.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('cupones')) {
            return;
        }

        Schema::create('cupones', function (Blueprint $table) {
            $table->id();
            $table->string('codigo', 40)->unique();
            $table->string('tipo', 20)->default('porcentaje');
            $table->decimal('valor', 10, 2);
            $table->decimal('monto_minimo', 10, 2)->nullable();
            $table->unsignedInteger('usos_maximos')->nullable();
            $table->unsignedInteger('usos')->default(0);
            $table->timestamp('vigente_desde')->nullable();
            $table->timestamp('vigente_hasta')->nullable();
            $table->boolean('activo')->default(true);
            $table->timestamps();

            $table->index(['activo', 'vigente_hasta']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cupones');
    }
};
