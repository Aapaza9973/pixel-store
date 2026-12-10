<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Quita la columna JSONB `imagenes`: la galería (`producto_imagenes`) es la
 * única fuente de la foto del producto.
 *
 * Nadie leía ni escribía esa columna: el modelo la tenía en `$fillable`, pero
 * ningún formulario, seeder ni prueba la usaba. Al borrarla no se pierde
 * ninguna foto. Es idempotente, así que puede correr sobre una base creada
 * desde el dump o sobre una migrada.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasColumn('productos', 'imagenes')) {
            Schema::table('productos', function (Blueprint $table) {
                $table->dropColumn('imagenes');
            });
        }
    }

    public function down(): void
    {
        if (! Schema::hasColumn('productos', 'imagenes')) {
            Schema::table('productos', function (Blueprint $table) {
                $table->jsonb('imagenes')->nullable();
            });
        }
    }
};
