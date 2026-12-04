# Runbook de Despliegue y Restauración de Backups — Pixel Store

**Responsable:** Einar (Ops / Gate G16)  
**Referencia técnica:** `docs/08-despliegue.md`  
**Alcance:** Despliegue sin tiempo muerto, verificación de servicios críticos y prueba formal de restauración (*restore*) de PostgreSQL.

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