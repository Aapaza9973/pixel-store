<?php

declare(strict_types=1);

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;
use PDO;

abstract class TestCase extends BaseTestCase
{
    /**
     * La base de tests se arma una sola vez por proceso.
     */
    private static bool $baseLista = false;

    protected function setUp(): void
    {
        parent::setUp();

        if ($this->app->environment('testing')) {
            $this->prepararBaseDeTests();
        }
    }

    /**
     * Carga las tablas base y después corre todas las migraciones.
     *
     * El dump solo aporta las tablas base: las migraciones son las que dejan
     * el esquema al día. Sin esto, una base de tests nueva queda atrasada.
     */
    private function prepararBaseDeTests(): void
    {
        if (self::$baseLista) {
            return;
        }

        $this->cargarSchemaSiEstaVacio();
        $this->migrar();

        self::$baseLista = true;
    }

    /**
     * Carga database/schema/pgsql-schema.sql con un PDO independiente.
     *
     * Se usa una conexión paralela para que la carga quede confirmada y no
     * sea revertida por la transacción que abre DatabaseTransactions.
     */
    private function cargarSchemaSiEstaVacio(): void
    {
        $tablas = DB::select("SELECT tablename FROM pg_tables WHERE schemaname = 'public'");

        if (count($tablas) > 0) {
            return;
        }

        $ruta = database_path('schema/pgsql-schema.sql');

        if (! is_file($ruta)) {
            return;
        }

        $config = config('database.connections.'.config('database.default'));

        $dsn = sprintf(
            'pgsql:host=%s;port=%s;dbname=%s',
            $config['host'],
            $config['port'],
            $config['database']
        );

        $pdo = new PDO($dsn, $config['username'], $config['password'], [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        ]);

        $pdo->exec(file_get_contents($ruta));
    }

    /**
     * Corre las migraciones en una conexión aparte.
     *
     * Los tests que usan DatabaseTransactions ya abrieron una transacción en
     * el setUp: si migráramos con la conexión por defecto, el esquema se
     * revertiría al terminar el primer test.
     */
    private function migrar(): void
    {
        $porDefecto = config('database.default');

        Config::set('database.connections.pgsql_migraciones', config('database.connections.'.$porDefecto));
        Config::set('database.default', 'pgsql_migraciones');

        try {
            Artisan::call('migrate', [
                '--database' => 'pgsql_migraciones',
                '--force' => true,
                // Las tablas base ya están cargadas: no recargar el dump.
                '--schema-path' => database_path('schema/sin-dump.sql'),
            ]);
        } finally {
            Config::set('database.default', $porDefecto);
            DB::purge('pgsql_migraciones');
        }
    }
}
