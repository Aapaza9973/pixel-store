<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Tarifas de envío configurables (T45).
 *
 * `tipo`: fija (monto plano), zona (monto por zona de la dirección) o
 * gratis_desde (monto, y 0 desde `monto_minimo`).
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('tarifas_envio')) {
            return;
        }

        Schema::create('tarifas_envio', function (Blueprint $table) {
            $table->id();
            $table->string('nombre', 120);
            $table->string('tipo', 20)->default('fija');
            $table->decimal('monto', 10, 2)->default(0);
            $table->decimal('monto_minimo', 10, 2)->nullable();
            $table->string('zona', 80)->nullable();
            $table->boolean('activo')->default(true);
            $table->timestamps();

            $table->index(['activo', 'tipo']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tarifas_envio');
    }
};
