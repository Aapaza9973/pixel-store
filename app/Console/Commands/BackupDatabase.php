<?php

declare(strict_types=1);

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Facades\Storage;
use Throwable;

/**
 * Backup diario de PostgreSQL (T38).
 *
 * Vuelca la base con `pg_dump` a un archivo temporal, lo comprime con gzip de
 * PHP (sin depender de binarios externos) y deja el `.sql.gz` en el disco
 * privado. La contraseña viaja por `PGPASSWORD` en el entorno del proceso, no
 * en la línea de comandos, para que no quede en el historial ni en `ps`.
 *
 * Restaurar está documentado en `docs/08-despliegue.md` y probado contra una
 * base descartable (ver sección «Restore probado»).
 */
class BackupDatabase extends Command
{
    protected $signature = 'backup:database
                            {--keep-days= : Días de retención (por defecto BACKUP_KEEP_DAYS)}
                            {--dry-run : Muestra el comando y el destino sin ejecutar nada}';

    protected $description = 'Vuelca PostgreSQL comprimido y borra los backups vencidos.';

    public function handle(): int
    {
        $conexion = config('database.connections.'.config('database.default'));

        if (($conexion['driver'] ?? null) !== 'pgsql') {
            $this->error('El comando solo soporta PostgreSQL: revisá DB_CONNECTION.');

            return self::FAILURE;
        }

        $directorio = trim((string) config('backup.path', 'backups'), '/');
        $nombre = 'pixel_store_'.now()->format('Ymd_His').'.sql.gz';
        $destino = $directorio.'/'.$nombre;
        $disco = Storage::disk('local');

        $comando = [
            (string) config('backup.pg_dump', 'pg_dump'),
            '--no-owner',
            '--no-acl',
            '-h', (string) $conexion['host'],
            '-p', (string) $conexion['port'],
            '-U', (string) $conexion['username'],
            '-d', (string) $conexion['database'],
        ];

        if ($this->option('dry-run')) {
            $this->line('Comando: '.implode(' ', $comando).' -f <temporal>');
            $this->line('Destino: '.$disco->path($destino));
            $this->line('Retención: '.$this->diasDeRetencion().' días');

            return self::SUCCESS;
        }

        $disco->makeDirectory($directorio);

        $temporal = tempnam(sys_get_temp_dir(), 'pixelstore_backup_');

        if ($temporal === false) {
            $this->error('No se pudo crear el archivo temporal del backup.');

            return self::FAILURE;
        }

        try {
            $resultado = Process::env(['PGPASSWORD' => (string) $conexion['password']])
                ->timeout(900)
                ->run([...$comando, '-f', $temporal]);

            if (! $resultado->successful()) {
                $this->error('pg_dump falló: '.trim($resultado->errorOutput()));

                return self::FAILURE;
            }

            $this->comprimir($temporal, $disco->path($destino));
        } catch (Throwable $e) {
            report($e);
            $this->error('No se pudo generar el backup: '.$e->getMessage());

            return self::FAILURE;
        } finally {
            if (is_file($temporal)) {
                @unlink($temporal);
            }
        }

        $tamano = $disco->exists($destino) ? $disco->size($destino) : 0;

        if ($tamano === 0) {
            $this->error('El backup quedó vacío: no se conserva.');

            return self::FAILURE;
        }

        $borrados = $this->limpiarVencidos($directorio);

        $mensaje = sprintf(
            '✅ Backup %s · %s KB · %d backup(s) vencidos eliminados.',
            $destino,
            number_format($tamano / 1024, 1, ',', '.'),
            $borrados
        );

        $this->info($mensaje);
        $this->notificar($mensaje);

        return self::SUCCESS;
    }

    private function comprimir(string $origen, string $destino): void
    {
        $entrada = fopen($origen, 'rb');
        $salida = gzopen($destino, 'wb9');

        if ($entrada === false || $salida === false) {
            throw new \RuntimeException('No se pudo abrir el archivo para comprimir.');
        }

        try {
            while (! feof($entrada)) {
                gzwrite($salida, (string) fread($entrada, 1024 * 512));
            }
        } finally {
            fclose($entrada);
            gzclose($salida);
        }
    }

    private function diasDeRetencion(): int
    {
        $opcion = $this->option('keep-days');

        if ($opcion !== null) {
            return max(1, (int) $opcion);
        }

        return max(1, (int) config('backup.keep_days', 14));
    }

    /**
     * Borra los `.sql.gz` más viejos que la retención.
     */
    private function limpiarVencidos(string $directorio): int
    {
        $limite = now()->subDays($this->diasDeRetencion())->getTimestamp();
        $borrados = 0;

        foreach (Storage::disk('local')->files($directorio) as $archivo) {
            if (! str_ends_with($archivo, '.sql.gz')) {
                continue;
            }

            if (Storage::disk('local')->lastModified($archivo) >= $limite) {
                continue;
            }

            Storage::disk('local')->delete($archivo);
            $borrados++;
        }

        return $borrados;
    }

    /**
     * Aviso best-effort: un fallo de correo no cambia el resultado del backup.
     */
    private function notificar(string $mensaje): void
    {
        $destinatario = config('backup.notify_email');

        if (! is_string($destinatario) || trim($destinatario) === '') {
            return;
        }

        try {
            Mail::raw($mensaje, fn ($mail) => $mail->to($destinatario)->subject('Backup de Pixel Store'));
        } catch (Throwable $e) {
            report($e);
        }
    }
}
