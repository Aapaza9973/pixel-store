# Runbook de Despliegue y Restauración de Backups — Pixel Store

**Responsable:** Einar (Ops / Gate G16)  
**Referencia técnica:** `docs/08-despliegue.md`  
**Alcance:** Despliegue sin tiempo muerto, verificación de servicios críticos y prueba formal de restauración (*restore*) de PostgreSQL.

**Estado del Sprint 3 al 2026-12-07:** 42 de 49 tareas cerradas (89 de 108 h).
Quedan 7 tareas abiertas: **T01** y **T40** por dependencia externa (Jose:
cotización y contrato del proveedor de cobro; Einar: compra real E2E en
producción, cierre de caja y acta de G16), **T02–T04** con el código escrito
pero en «En progreso» hasta homologar el cobro real, y **T28/T31** (Rich Results
y Search Console). Este runbook **no se ejecutó todavía contra un servidor**: no
hay entorno de producción desplegado, así que el procedimiento sigue sin validar
en el VPS.

---

## 1. Procedimiento de despliegue estándar (Actualización)

Ejecutar desde `/home/pixelstore/pixel-store` como usuario `pixelstore`:

```bash
# 1. Activar modo mantenimiento con reintento automático cada 60s
php artisan down --retry=60

# 2. Descargar última versión aprobada de main
git fetch origin main
git pull origin main

# 3. Instalar dependencias limpias de producción
composer install --no-dev --optimize-autoloader
npm ci && npm run build && rm -rf node_modules

# 4. Ejecutar migraciones de base de datos
php artisan migrate --force

# 5. Reconstruir cachés de configuración, rutas, vistas y eventos
php artisan config:cache
php artisan route:cache
php artisan view:cache
php artisan event:cache

# 6. Reiniciar workers de cola para tomar el código nuevo
php artisan queue:restart

# 7. Reactivar aplicación
php artisan up
```

---

## 2. Backups y restore probado (T38)

> **Estado al 2026-12-05: probado solo en local, nunca en un servidor.**
> El comando `backup:database` y el restore se ejecutaron en la máquina de
> desarrollo porque **todavía no existe servidor de producción**; nada de esta
> sección se corrió contra el VPS. Esta sección además **no la revisó una
> persona**: la redactó el agente de desarrollo y falta la lectura crítica de
> Einar (o de quien ejecute el primer despliegue) contra el servidor real.
> Para cerrarla: configurar el binario en el `.env` del servidor, esperar el
> primer backup de las 02:00, repetir el restore en una base descartable del
> servidor y firmar la evidencia con fecha y nombre.

**Binario y retención** (`.env` del servidor):

```env
BACKUP_PATH=backups
BACKUP_PGDUMP_PATH=/usr/bin/pg_dump
BACKUP_KEEP_DAYS=14
BACKUP_NOTIFY_EMAIL=admin@pixelstore.com
```

`php artisan backup:database` está programado a las **02:00 America/La_Paz**
(`routes/console.php`). Vuelca con `pg_dump`, comprime con gzip de PHP en
`storage/app/private/backups/`, borra los backups vencidos y aborta si el archivo
queda vacío. Prueba en seco: `php artisan backup:database --dry-run`.

### Procedimiento de restore

1. Elegir el backup: `ls -t storage/app/private/backups/*.sql.gz | head -1`.
2. Crear una base descartable (`pixel_store_restore_check`) y restaurar ahí
   primero; nunca directo sobre producción.
3. Verificar conteos de `ventas`, `pagos`, `productos` y `users` contra la base
   viva.
4. Recién entonces: `php artisan down --retry=60`, restaurar sobre `pixel_store`,
   `php artisan up`.
5. Borrar la base descartable.

Los comandos exactos están en `docs/08-despliegue.md` → «Restaurar un backup
(procedimiento probado)».

### Evidencia del último restore

| Dato | Valor |
|---|---|
| Fecha | 2026-12-05, local, PostgreSQL 18.6 |
| Backup | `pixel_store_20261205_202735.sql.gz` (8,5 MB) |
| Restaurado en | `pixel_store_restore_check` en 10 s, sin errores |
| Verificación | 24 ventas · 15 productos · 6 pagos · 5 usuarios: coincide con el origen |
| Limpieza | base descartable eliminada |

## 3. Verificación después del despliegue

- [ ] `php artisan migrate:status` sin pendientes.
- [ ] Login y dashboard responden; catálogo público abre.
- [ ] `php artisan schedule:list` muestra `backup:database` a las 02:00 y
      `pedidos:recordar`/`pedidos:expirar` cada hora.
- [ ] `supervisorctl status pixel-store-worker:*` en `RUNNING`.
- [ ] Un pedido de prueba recorre checkout → correo → panel de pedidos web.
- [ ] Logs sin errores nuevos (`storage/logs/laravel.log`).
