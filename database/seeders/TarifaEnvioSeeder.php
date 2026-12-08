<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\TarifaEnvio;
use Illuminate\Database\Seeder;

/**
 * Tarifa inicial del delivery (T45). El dueño ajusta el monto desde el panel.
 */
class TarifaEnvioSeeder extends Seeder
{
    public function run(): void
    {
        TarifaEnvio::firstOrCreate(
            ['nombre' => 'Delivery estándar'],
            [
                'tipo' => TarifaEnvio::FIJA,
                'monto' => 15,
                'monto_minimo' => null,
                'zona' => null,
                'activo' => true,
            ]
        );
    }
}
