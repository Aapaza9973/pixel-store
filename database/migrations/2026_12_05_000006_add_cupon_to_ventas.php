<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Cupón aplicado a la venta (T35): queda el código y el monto descontado.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('ventas', 'cupon_id')) {
            Schema::table('ventas', function (Blueprint $table) {
                $table->foreignId('cupon_id')->nullable()->constrained('cupones')->nullOnDelete();
            });
        }

        if (! Schema::hasColumn('ventas', 'descuento_cupon')) {
            Schema::table('ventas', function (Blueprint $table) {
                $table->decimal('descuento_cupon', 10, 2)->default(0);
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('ventas', 'cupon_id')) {
            Schema::table('ventas', function (Blueprint $table) {
                $table->dropConstrainedForeignId('cupon_id');
            });
        }

        if (Schema::hasColumn('ventas', 'descuento_cupon')) {
            Schema::table('ventas', function (Blueprint $table) {
                $table->dropColumn('descuento_cupon');
            });
        }
    }
};
