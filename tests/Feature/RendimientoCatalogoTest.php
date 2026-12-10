<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Categoria;
use App\Models\Marca;
use App\Models\Producto;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * Presupuesto de desempeño del catálogo público (ISO 25010: eficiencia).
 *
 * Lo que vigila es el N+1: la página de listado tiene que gastar la misma
 * cantidad de consultas con 3 productos que con 28. El tope de tiempo es ancho
 * a propósito (el runner de CI es más lento que una laptop); una regresión de
 * verdad lo supera con holgura.
 *
 * Presupuesto escrito en `docs/22-modelo-calidad-iso-25000.md`.
 */
class RendimientoCatalogoTest extends TestCase
{
    use DatabaseTransactions;

    /** Tope de tiempo por página en entorno de test. */
    private const MAX_MS = 3000;

    /** Tope de consultas de la ficha de producto. */
    private const MAX_CONSULTAS_FICHA = 40;

    private Categoria $categoria;

    private Marca $marca;

    protected function setUp(): void
    {
        parent::setUp();

        $this->categoria = Categoria::create(['nombre' => 'Categoría Rendimiento', 'tipo' => 'Componente']);
        $this->marca = Marca::create(['nombre' => 'Marca Rendimiento']);
    }

    private function crearProductos(int $cantidad, int $desde = 1): void
    {
        for ($i = $desde; $i < $desde + $cantidad; $i++) {
            Producto::create([
                'categoria_id' => $this->categoria->id,
                'marca_id' => $this->marca->id,
                'nombre' => "Producto Rendimiento {$i}",
                'precio_unitario' => 100 + $i,
                'stock' => 5,
                'umbral_alerta' => 1,
                'visible_catalogo' => true,
            ]);
        }
    }

    /**
     * @return array{consultas: int, ms: float}
     */
    private function medir(string $url): array
    {
        DB::flushQueryLog();
        DB::enableQueryLog();

        $inicio = microtime(true);

        $this->get($url)->assertOk();

        $ms = (microtime(true) - $inicio) * 1000;
        $consultas = count(DB::getQueryLog());

        DB::disableQueryLog();

        return ['consultas' => $consultas, 'ms' => $ms];
    }

    public function test_el_listado_no_hace_consultas_de_mas_al_crecer_el_catalogo(): void
    {
        $this->crearProductos(3);

        $conTres = $this->medir(route('catalogo.index'));

        $this->crearProductos(25, desde: 4);

        $conVeintiocho = $this->medir(route('catalogo.index'));

        // Tolerancia de 2: una consulta de paginación o de conteo puede variar.
        $this->assertLessThanOrEqual(
            $conTres['consultas'] + 2,
            $conVeintiocho['consultas'],
            "N+1 en el listado: {$conTres['consultas']} consultas con 3 productos y {$conVeintiocho['consultas']} con 28."
        );

        $this->assertLessThanOrEqual(
            self::MAX_MS,
            $conVeintiocho['ms'],
            "El listado tardó {$conVeintiocho['ms']} ms con 28 productos."
        );
    }

    public function test_la_ficha_de_producto_responde_dentro_del_presupuesto(): void
    {
        $this->crearProductos(1);
        $producto = Producto::query()->firstOrFail();

        $medicion = $this->medir(route('catalogo.producto', $producto->slug));

        $this->assertLessThanOrEqual(
            self::MAX_CONSULTAS_FICHA,
            $medicion['consultas'],
            "La ficha gastó {$medicion['consultas']} consultas."
        );

        $this->assertLessThanOrEqual(self::MAX_MS, $medicion['ms'], "La ficha tardó {$medicion['ms']} ms.");
    }
}
