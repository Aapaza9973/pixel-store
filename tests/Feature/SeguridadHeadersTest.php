<?php

declare(strict_types=1);

namespace Tests\Feature;

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

/**
 * Cabeceras de seguridad de `App\Http\Middleware\SecurityHeaders`.
 *
 * El objetivo es que la política no rompa lo que ya funciona (Alpine, Vite,
 * fuentes, Chart.js del panel) y que HSTS nunca viaje por HTTP.
 */
class SeguridadHeadersTest extends TestCase
{
    use DatabaseTransactions;

    public function test_el_catalogo_llega_con_las_cabeceras_de_seguridad(): void
    {
        $response = $this->get(route('home'));

        $response->assertOk();
        $response->assertHeader('X-Frame-Options', 'DENY');
        $response->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');

        $csp = $response->headers->get('Content-Security-Policy');

        $this->assertIsString($csp);
        $this->assertStringContainsString("default-src 'self'", $csp);
        $this->assertStringContainsString("frame-ancestors 'none'", $csp);
        $this->assertStringContainsString("object-src 'none'", $csp);
        $this->assertStringContainsString("base-uri 'self'", $csp);
        $this->assertStringContainsString("form-action 'self'", $csp);
    }

    public function test_la_csp_deja_funcionar_a_alpine_vite_y_las_fuentes(): void
    {
        $csp = (string) $this->get(route('home'))->headers->get('Content-Security-Policy');

        // Alpine evalúa expresiones con `new Function`.
        $this->assertStringContainsString("'unsafe-eval'", $csp);

        // Handlers en línea y bloques <script> existentes.
        $this->assertStringContainsString("'unsafe-inline'", $csp);

        // Vite inyecta estilos con <style> y sirve el JS desde su puerto.
        $this->assertStringContainsString('style-src', $csp);
        $this->assertStringContainsString('https://fonts.bunny.net', $csp);

        // Chart.js del panel y el HMR de desarrollo.
        $this->assertStringContainsString('https://cdn.jsdelivr.net', $csp);
        $this->assertStringContainsString('ws://127.0.0.1:5173', $csp);

        // Chrome rechaza IPv6 entre corchetes y llena la consola de errores.
        $this->assertStringNotContainsString('[::1]', $csp);
    }

    public function test_el_login_del_panel_tambien_lleva_las_cabeceras(): void
    {
        $response = $this->get(route('login'));

        $response->assertOk();
        $response->assertHeader('X-Frame-Options', 'DENY');
        $this->assertNotNull($response->headers->get('Content-Security-Policy'));
    }

    public function test_hsts_no_se_envia_por_http(): void
    {
        $this->get(route('home'))
            ->assertHeaderMissing('Strict-Transport-Security');
    }

    public function test_hsts_se_envia_sobre_https(): void
    {
        $response = $this->get('https://localhost/');

        $response->assertOk();
        $response->assertHeader(
            'Strict-Transport-Security',
            'max-age=31536000; includeSubDomains'
        );
    }

    public function test_el_max_age_de_hsts_sale_de_la_configuracion(): void
    {
        config(['seguridad.cabeceras.hsts_max_age' => 600]);

        $this->get('https://localhost/')
            ->assertHeader('Strict-Transport-Security', 'max-age=600; includeSubDomains');
    }

    public function test_las_cabeceras_se_pueden_apagar_por_configuracion(): void
    {
        config(['seguridad.cabeceras.habilitadas' => false]);

        $this->get(route('home'))
            ->assertHeaderMissing('Content-Security-Policy')
            ->assertHeaderMissing('X-Frame-Options');
    }

    public function test_la_csp_deja_enviar_el_pago_al_checkout_del_proveedor(): void
    {
        $csp = (string) $this->get(route('home'))->headers->get('Content-Security-Policy');

        // Sin este origen el navegador cancela la redirección del formulario de
        // pago y el comprador nunca llega a Stripe.
        $this->assertStringContainsString("form-action 'self' https://checkout.stripe.com", $csp);
    }

    public function test_la_csp_permite_el_origen_de_pagos_que_configure_el_entorno(): void
    {
        config(['seguridad.csp.formularios' => 'https://checkout.stripe.com,https://pagos.ejemplo.com']);

        $csp = (string) $this->get(route('home'))->headers->get('Content-Security-Policy');

        $this->assertStringContainsString('https://pagos.ejemplo.com', $csp);
    }

    public function test_el_catalogo_sigue_renderizando_alpine(): void
    {
        $response = $this->get(route('home'));

        $response->assertOk();
        // Regresión: la página con el carrito Alpine sigue completa.
        $response->assertSee('x-data="carritoPublico()"', false);
        $response->assertSee('Ir al contenido', false);
    }
}
