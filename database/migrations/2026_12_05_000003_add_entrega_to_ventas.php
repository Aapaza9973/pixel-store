<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Entrega del pedido (T18): retiro en tienda o delivery, con su costo.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('ventas', 'tipo_entrega')) {
            Schema::table('ventas', function (Blueprint $table) {
                $table->string('tipo_entrega', 20)->default('retiro');
            });
        }

        if (! Schema::hasColumn('ventas', 'costo_envio')) {
            Schema::table('ventas', function (Blueprint $table) {
                $table->decimal('costo_envio', 10, 2)->default(0);
            });
        }
    }

    public function down(): void
    {
        foreach (['tipo_entrega', 'costo_envio'] as $columna) {
            if (Schema::hasColumn('ventas', $columna)) {
                Schema::table('ventas', function (Blueprint $table) use ($columna) {
                    $table->dropColumn($columna);
                });
            }
        }
    }
};
