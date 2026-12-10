<?php

declare(strict_types=1);

namespace Tests\Feature;

use Tests\TestCase;

/**
 * El endpoint de salud es la pieza que permite vigilar el sistema desde afuera
 * (lineamiento «evitar un solo punto de falla»). Responde sin sesión y no
 * expone nada interno.
 */
class SaludTest extends TestCase
{
    public function test_la_salud_responde_ok_con_los_tres_chequeos(): void
    {
        $response = $this->get(route('salud'));

        $response->assertOk();
        $response->assertJson([
            'ok' => true,
            'checks' => [
                'base_de_datos' => true,
                'cache' => true,
                'almacenamiento' => true,
            ],
        ]);

        $response->assertJsonStructure(['ok', 'checks', 'hora']);
    }

    public function test_la_salud_no_expone_datos_internos(): void
    {
        $datos = $this->get(route('salud'))->json();

        $this->assertSame(['ok', 'checks', 'hora'], array_keys($datos));
        $this->assertStringNotContainsString('password', (string) json_encode($datos));
        $this->assertStringNotContainsString('APP_KEY', (string) json_encode($datos));
    }
}
