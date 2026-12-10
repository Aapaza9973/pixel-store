<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Quita la columna `imagen_principal`: la galería (`producto_imagenes`) es la
 * única fuente de la foto del producto.
 *
 * La columna era un espejo de la principal de la galería y quedó sin uso. Al
 * borrarla no se pierde ninguna foto: toda foto vive en la galería. Es
 * idempotente, así que puede correr sobre una base creada desde el dump o
 * sobre una migrada.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasColumn('productos', 'imagen_principal')) {
            Schema::table('productos', function (Blueprint $table) {
                $table->dropColumn('imagen_principal');
            });
        }
    }

    public function down(): void
    {
        if (! Schema::hasColumn('productos', 'imagen_principal')) {
            Schema::table('productos', function (Blueprint $table) {
                $table->string('imagen_principal', 255)->nullable();
            });
        }
    }
};
