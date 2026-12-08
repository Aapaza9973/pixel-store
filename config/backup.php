<?php

declare(strict_types=1);

return [

    /*
    |--------------------------------------------------------------------------
    | Backups de PostgreSQL
    |--------------------------------------------------------------------------
    |
    | El comando `backup:database` vuelca la base con pg_dump y comprime el
    | resultado. Las rutas binarias se configuran por entorno porque cambian
    | entre Windows (instalación de PostgreSQL) y Linux (servidor).
    |
    */

    'path' => env('BACKUP_PATH', 'backups'),

    // `BACKUP_MYSQLDUMP_PATH` es la clave histórica del runbook: se acepta
    // mientras se migra a `BACKUP_PGDUMP_PATH`. Un valor vacío en .env no
    // debe dejar el comando sin binario.
    'pg_dump' => env('BACKUP_PGDUMP_PATH') ?: (env('BACKUP_MYSQLDUMP_PATH') ?: 'pg_dump'),

    'keep_days' => (int) env('BACKUP_KEEP_DAYS', 14),

    'notify_email' => env('BACKUP_NOTIFY_EMAIL'),

];
