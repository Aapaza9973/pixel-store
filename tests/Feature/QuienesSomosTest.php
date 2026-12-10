<?php

namespace Tests\Feature;

use Tests\TestCase;

/**
 * Página institucional «Quiénes somos»: texto corto, datos de la tienda desde
 * la configuración y enlace visible en el pie.
 */
class QuienesSomosTest extends TestCase
{
    public function test_la_pagina_muestra_los_datos_de_la_tienda(): void
    {
        $response = $this->get(route('quienes-somos'));

        $response->assertOk();
        $response->assertSee('Quiénes somos');
        $response->assertSee(config('tienda.direccion'), false);
        $response->assertSee(config('tienda.ciudad'), false);
        $response->assertSee(config('tienda.horario'), false);
        $response->assertSee(config('tienda.whatsapp'), false);
        $response->assertSee('mailto:'.config('tienda.email'), false);
    }

    public function test_la_pagina_explica_como_comprar(): void
    {
        $response = $this->get(route('quienes-somos'));

        $response->assertOk();
        $response->assertSee('Cómo comprar');
        $response->assertSee(route('catalogo.index'), false);
        $response->assertSee(route('pedido.mi'), false);
    }

    public function test_el_pie_enlaza_la_pagina(): void
    {
        $this->get(route('catalogo.index'))
            ->assertOk()
            ->assertSee(route('quienes-somos'), false);
    }

    public function test_el_sitemap_incluye_la_pagina(): void
    {
        $this->get(route('sitemap'))
            ->assertOk()
            ->assertSee(route('quienes-somos'), false);
    }
}
