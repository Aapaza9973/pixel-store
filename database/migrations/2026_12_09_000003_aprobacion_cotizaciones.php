<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Aprobación de cotizaciones.
 *
 * - El estado `Aprobada` marca la solicitud que ventas aceptó: el cliente ve
 *   el descuento aplicado y puede pasar a pagar.
 * - `aprobada_at` y `aprobada_por_id` dicen cuándo y quién aprobó.
 *
 * El enum de PostgreSQL se amplía con `ADD VALUE IF NOT EXISTS`; quitar un
 * valor de un enum no es trivial, así que `down()` no lo borra.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::statement("ALTER TYPE enum_cotizacion_estado ADD VALUE IF NOT EXISTS 'Aprobada'");

        Schema::table('cotizaciones', function (Blueprint $table): void {
            if (! Schema::hasColumn('cotizaciones', 'aprobada_at')) {
                $table->timestamp('aprobada_at')->nullable();
            }
        });

        Schema::table('cotizaciones', function (Blueprint $table): void {
            if (! Schema::hasColumn('cotizaciones', 'aprobada_por_id')) {
                $table->foreignId('aprobada_por_id')->nullable()
                    ->constrained('users')->nullOnDelete();
            }
        });
    }

    public function down(): void
    {
        if (Schema::hasColumn('cotizaciones', 'aprobada_por_id')) {
            Schema::table('cotizaciones', function (Blueprint $table): void {
                $table->dropConstrainedForeignId('aprobada_por_id');
            });
        }

        if (Schema::hasColumn('cotizaciones', 'aprobada_at')) {
            Schema::table('cotizaciones', function (Blueprint $table): void {
                $table->dropColumn('aprobada_at');
            });
        }
    }
};
