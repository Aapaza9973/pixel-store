<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * T02: trazabilidad del cobro externo en `pagos`.
 *
 * - `proveedor` dice quién cobró (pagosya). Un pago del mostrador, una
 *   transferencia aprobada por el panel o el modo simulado lo dejan en null:
 *   no pasaron por un proveedor externo.
 * - `estado_externo` guarda el último estado que informó el proveedor
 *   (`pending`, `processing`, `completed`, `expired`…). No reemplaza a
 *   `estado`, que sigue siendo el estado interno del pago: por eso un
 *   checkout `completed` sin webhook queda visible como `estado_externo`
 *   y el pago interno sigue `Pendiente` hasta que la firma lo acredite.
 *
 * `referencia` ya existía y guarda el `checkout_id`, que es la referencia
 * externa propiamente dicha.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('pagos', 'proveedor')) {
            Schema::table('pagos', function (Blueprint $table) {
                $table->string('proveedor', 40)->nullable();
            });
        }

        if (! Schema::hasColumn('pagos', 'estado_externo')) {
            Schema::table('pagos', function (Blueprint $table) {
                $table->string('estado_externo', 40)->nullable();
            });
        }
    }

    public function down(): void
    {
        foreach (['estado_externo', 'proveedor'] as $columna) {
            if (Schema::hasColumn('pagos', $columna)) {
                Schema::table('pagos', function (Blueprint $table) use ($columna) {
                    $table->dropColumn($columna);
                });
            }
        }
    }
};
