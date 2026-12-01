<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Support\Pagos\EntornoPagos;
use LogicException;
use PHPUnit\Framework\TestCase;

class EntornoPagosTest extends TestCase
{
    public function test_permite_simulado_fuera_de_produccion(): void
    {
        EntornoPagos::validar('local', 'simulado');
        EntornoPagos::validar('testing', 'simulado');

        $this->addToAssertionCount(1);
    }

    public function test_permite_produccion_en_produccion(): void
    {
        EntornoPagos::validar('production', 'produccion');

        $this->addToAssertionCount(1);
    }

    public function test_rechaza_simulado_en_produccion(): void
    {
        $this->expectException(LogicException::class);
        $this->expectExceptionMessage('PAGOS_MODO=simulado no está permitido en producción');

        EntornoPagos::validar('production', 'simulado');
    }

    public function test_rechaza_un_modo_desconocido(): void
    {
        $this->expectException(LogicException::class);
        $this->expectExceptionMessage('no es válido');

        EntornoPagos::validar('local', 'pagosya');
    }
}
