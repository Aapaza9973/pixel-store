<?php

declare(strict_types=1);

namespace Tests\Feature;

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

/**
 * Páginas legales públicas del checklist de G16 (Términos, Privacidad y
 * Devoluciones) y sus enlaces desde el checkout y el pie.
 */
class PaginasLegalesTest extends TestCase
{
    use DatabaseTransactions;

    public function test_las_tres_paginas_legales_responden_sin_sesion(): void
    {
        $paginas = [
            'legal.terminos' => 'Términos y condiciones de compra',
            'legal.privacidad' => 'Política de privacidad',
            'legal.devoluciones' => 'Devoluciones y garantías',
        ];

        foreach ($paginas as $ruta => $titulo) {
            $response = $this->get(route($ruta));

            $response->assertOk();
            $response->assertSee($titulo, false);
            $response->assertSee('Páginas legales', false);
        }
    }

    public function test_las_tres_paginas_legales_muestran_el_mismo_contacto(): void
    {
        foreach (['legal.terminos', 'legal.privacidad', 'legal.devoluciones'] as $ruta) {
            $response = $this->get(route($ruta));

            $response->assertOk();
            $response->assertSee(config('tienda.whatsapp_url'), false);
            $response->assertSee('mailto:'.config('tienda.email'), false);
            $response->assertSee(config('tienda.whatsapp'), false);
            $response->assertSee(config('tienda.direccion'), false);
            $response->assertSee(config('tienda.horario'), false);
        }
    }

    public function test_los_terminos_cubren_pago_entrega_y_vencimiento(): void
    {
        $response = $this->get(route('legal.terminos'));

        $response->assertOk();
        $response->assertSee('Formas de pago', false);
        $response->assertSee('24 horas', false);
        $response->assertSee('comprobante interno de venta', false);
        $response->assertSee('no es una factura fiscal', false);
    }

    public function test_la_privacidad_declara_los_datos_y_los_derechos(): void
    {
        $response = $this->get(route('legal.privacidad'));

        $response->assertOk();
        $response->assertSee('Qué datos recopilamos', false);
        $response->assertSee('localStorage', false);
        $response->assertSee('Tus derechos', false);
        $response->assertSee('No vendemos ni alquilamos datos personales a terceros.', false);
    }

    public function test_las_devoluciones_definen_plazos_y_numero_de_serie(): void
    {
        $response = $this->get(route('legal.devoluciones'));

        $response->assertOk();
        $response->assertSee('7 días', false);
        $response->assertSee('30 días', false);
        $response->assertSee('número de serie', false);
        $response->assertSee('5 días hábiles', false);
    }

    public function test_los_plazos_de_devolucion_salen_de_la_configuracion(): void
    {
        config([
            'politicas.devolucion_dias' => 9,
            'politicas.garantia_dias' => 45,
            'politicas.revision_dias_habiles' => 7,
            'politicas.reembolso_dias_habiles' => 12,
        ]);

        $this->get(route('legal.devoluciones'))
            ->assertOk()
            ->assertSee('9 días', false)
            ->assertSee('45 días', false)
            ->assertSee('7 días hábiles', false)
            ->assertSee('12 días hábiles', false);

        // Los términos usan la misma fuente para el plazo de la devolución.
        $this->get(route('legal.terminos'))
            ->assertOk()
            ->assertSee('dentro de los 9 días de la entrega', false);
    }

    public function test_devoluciones_avisa_que_los_plazos_no_estan_confirmados(): void
    {
        $this->get(route('legal.devoluciones'))
            ->assertOk()
            ->assertSee('Plazos pendientes de confirmación', false);
    }

    public function test_el_aviso_desaparece_cuando_el_dueno_confirma_los_plazos(): void
    {
        config(['politicas.confirmados_por_dueno' => true]);

        $this->get(route('legal.devoluciones'))
            ->assertOk()
            ->assertDontSee('Plazos pendientes de confirmación', false);
    }

    public function test_el_pie_enlaza_las_tres_paginas_legales(): void
    {
        $response = $this->get(route('legal.terminos'));

        $response->assertOk();
        $response->assertSee(route('legal.terminos'), false);
        $response->assertSee(route('legal.privacidad'), false);
        $response->assertSee(route('legal.devoluciones'), false);
    }

    public function test_el_checkout_enlaza_las_tres_paginas_legales(): void
    {
        $response = $this->get(route('catalogo.checkout'));

        $response->assertOk();
        $response->assertSee('Al confirmar el pedido aceptás', false);
        $response->assertSee(route('legal.terminos'), false);
        $response->assertSee(route('legal.privacidad'), false);
        $response->assertSee(route('legal.devoluciones'), false);
    }
}
