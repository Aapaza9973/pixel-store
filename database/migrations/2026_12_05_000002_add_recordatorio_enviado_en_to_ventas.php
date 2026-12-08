<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Marca del recordatorio único de pedido por vencer (T11/T43).
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasColumn('ventas', 'recordatorio_enviado_en')) {
            return;
        }

        Schema::table('ventas', function (Blueprint $table) {
            $table->timestamp('recordatorio_enviado_en')->nullable();
        });
    }

    public function down(): void
    {
        if (! Schema::hasColumn('ventas', 'recordatorio_enviado_en')) {
            return;
        }

        Schema::table('ventas', function (Blueprint $table) {
            $table->dropColumn('recordatorio_enviado_en');
        });
    }
};
