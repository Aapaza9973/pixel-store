<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Cotizaciones solicitadas desde el catálogo público.
 *
 * - `user_id` pasa a nulo: una solicitud web no tiene vendedor; la atiende quien
 *   la tome desde el panel.
 * - `origen` distingue la solicitud del catálogo de la cotización de mostrador.
 * - `token` es la única credencial para que el cliente vea su cotización sin
 *   cuenta; sin el token la URL responde 404.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('cotizaciones', function (Blueprint $table): void {
            $table->unsignedBigInteger('user_id')->nullable()->change();
        });

        Schema::table('cotizaciones', function (Blueprint $table): void {
            if (! Schema::hasColumn('cotizaciones', 'origen')) {
                $table->string('origen', 20)->default('mostrador');
            }
        });

        Schema::table('cotizaciones', function (Blueprint $table): void {
            if (! Schema::hasColumn('cotizaciones', 'token')) {
                $table->string('token', 64)->nullable()->unique();
            }
        });
    }

    public function down(): void
    {
        Schema::table('cotizaciones', function (Blueprint $table): void {
            if (Schema::hasColumn('cotizaciones', 'token')) {
                $table->dropUnique(['token']);
            }
        });

        Schema::table('cotizaciones', function (Blueprint $table): void {
            if (Schema::hasColumn('cotizaciones', 'origen')) {
                $table->dropColumn('origen');
            }
        });

        Schema::table('cotizaciones', function (Blueprint $table): void {
            if (Schema::hasColumn('cotizaciones', 'token')) {
                $table->dropColumn('token');
            }
        });

        Schema::table('cotizaciones', function (Blueprint $table): void {
            $table->unsignedBigInteger('user_id')->nullable(false)->change();
        });
    }
};
