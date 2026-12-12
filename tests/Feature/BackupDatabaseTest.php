<?php

declare(strict_types=1);

namespace Tests\Feature;

use Illuminate\Console\Scheduling\Schedule;
use Tests\TestCase;

/**
 * T38 — el comando de backup documentado en el runbook existe y no toca datos
 * en modo `--dry-run`.
 */
class BackupDatabaseTest extends TestCase
{
    public function test_el_dry_run_muestra_comando_y_destino(): void
    {
        $this->artisan('backup:database', ['--dry-run' => true])
            ->expectsOutputToContain('pg_dump')
            ->expectsOutputToContain('backups/')
            ->assertSuccessful();
    }

    public function test_el_comando_esta_programado_a_las_dos_de_la_manana(): void
    {
        $eventos = collect(app(Schedule::class)->events())
            ->filter(fn ($evento) => str_contains((string) $evento->command, 'backup:database'));

        $this->assertCount(1, $eventos);
        $this->assertSame('0 2 * * *', $eventos->first()->expression);
    }
}
