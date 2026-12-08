<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * T06 — comprobantes de pago del plan B (transferencia).
 *
 * El comprador sube una imagen o un PDF desde una ruta con token; el archivo
 * vive en el disco privado (`storage/app/private`) y solo se sirve por la ruta
 * autenticada del panel. `estado` arranca en `Pendiente` y lo resuelve la
 * conciliación (T07): `Aprobado` acredita el pedido, `Rechazado` lo devuelve con
 * motivo.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('comprobantes_pago')) {
            return;
        }

        Schema::create('comprobantes_pago', function (Blueprint $table) {
            $table->id();

            $table->foreignId('venta_id')->constrained('ventas')->restrictOnDelete();

            // Ruta relativa dentro del disco privado: nunca se expone la ruta real.
            $table->string('archivo', 255);
            $table->string('nombre_original', 255)->nullable();
            $table->string('mime', 100)->nullable();
            $table->unsignedInteger('tamano')->nullable()->comment('Bytes');

            $table->string('estado', 20)->default('Pendiente')->comment('Pendiente|Aprobado|Rechazado');
            $table->foreignId('aprobado_por')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('aprobado_en')->nullable();
            $table->string('motivo', 255)->nullable()->comment('Motivo del rechazo');

            $table->timestamps();

            $table->index(['venta_id', 'estado']);
            $table->index('estado');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('comprobantes_pago');
    }
};
