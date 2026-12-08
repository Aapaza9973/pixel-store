# Checklist de Salida a Producción y Acta Gate G16 — Sprint 3

**Proyecto:** Pixel Store — Tienda Pública y Gestión Interna  
**Gate:** G16 (Salida a producción — Día D7)  
**Responsable:** Einar  
**Guía técnica asociada:** `docs/08-despliegue.md` y `Doc requerimientos/Runbook despliegue.md`

**Estado del Sprint 3 al 2026-12-07:** 42 de 49 tareas cerradas (89 de 108 h).
Quedan 7 tareas abiertas: **T01** y **T40** por dependencia externa (Jose:
cotización y contrato del proveedor de cobro; Einar: compra real E2E en
producción, cierre de caja y acta de G16), **T02–T04** con el código escrito
pero en «En progreso» hasta homologar el cobro real de T01, y **T28/T31**
(Rich Results y Search Console). Ninguna casilla de este checklist se ejecutó
todavía: no hay servidor de producción.

---

## 1. Inventario de Secretos y Rotación de Claves (T37)

- [ ] `.env` y `.env.testing` excluidos del control de versiones (verificado con `git status` y `.gitignore`).
- [ ] `APP_KEY` de producción generada desde cero (`php artisan key:generate --show`), distinta a desarrollo y `.env.testing`.
- [ ] Credenciales de PostgreSQL (`DB_PASSWORD`) rotadas con contraseña aleatoria de ≥ 24 caracteres.
- [ ] Credenciales SMTP reales configuradas (`MAIL_HOST`, `MAIL_PORT`, `MAIL_USERNAME`, `MAIL_PASSWORD`) sin contraseñas de prueba.
- [ ] Variables de pago (`PAGOS_MODO`, `PAGOS_PROVEEDOR`, `PAGOSYA_API_KEY`, `PAGOSYA_WEBHOOK_SECRET`) verificadas y sin claves quemadas en el código.

| Variable / Secreto | Ubicación | Estado de rotación | Verificado por |
|---|---|---|---|
| `APP_KEY` (Producción) | `.env` servidor | [ ] Rotada | Einar |
| `APP_KEY` (Testing) | `.env.testing` local | [ ] Rotada | Einar |
| `DB_PASSWORD` | `.env` servidor | [ ] Rotada | Einar |
| `MAIL_PASSWORD` | `.env` servidor | [ ] Configurada | Einar |
| `PAGOSYA_WEBHOOK_SECRET` | `.env` servidor | [ ] Configurada / N/A Plan B | Einar |

---

## 2. Verificación Técnica Pre-Publicación (T39)

- [ ] **Dependencias de Gates:** Gates **G12** (correos), **G14** (envío, cupones, caja) y **G15** (SEO y medición) cerrados en verde.
- [ ] **Entorno Laravel:** `APP_ENV=production` y `APP_DEBUG=false` confirmados.
- [ ] **Coherencia con G9 (`PAGOS_MODO`):**
  - [ ] Si G9 aprobó pasarela: `PAGOS_MODO=produccion` y `PAGOSYA_AMBIENTE=produccion`.
  - [ ] Si G9 activó Plan B (transferencia + comprobante): `PAGOS_MODO=simulado` / deshabilitado y subida de comprobantes activa.
- [ ] **Infraestructura (`docs/08-despliegue.md`):**
  - [ ] Certificado SSL/TLS activo (`https://`) con redirección `301` desde HTTP y cabecera `HSTS`.
  - [ ] Workers de cola (`supervisorctl`) y cron del scheduler (`schedule:run`) activos.
  - [ ] Backup automático configurado a las `02:00` (`America/La_Paz`) y *restore* probado según Runbook (T38). **Verificado en local el 2026-12-05** (`docs/08` → «Restore probado»); **nunca corrió en un servidor porque todavía no hay entorno de producción**, y la sección nueva del Runbook **no fue revisada por una persona**. Falta configurarlo, esperar el primer backup real de las 02:00 y repetir el restore en el servidor.
  - [ ] Modo mantenimiento probado (`php artisan down` / `php artisan up`).
- [ ] **Políticas legales visibles:** Enlaces a Términos y Condiciones, Política de Privacidad y Política de Devoluciones accesibles en el checkout y pie de página.

---

## 3. Validación End-to-End y Acta de Cierre G16 (T40)

- [ ] **Prueba E2E en entorno productivo:**
  1. Registro de pedido web con selección de entrega (retiro o delivery) y cálculo de total.
  2. Pago confirmado (vía pasarela o aprobación de comprobante con usuario autorizado).
  3. Recepción de correo de confirmación y generación de comprobante.
  4. Verificación del ingreso en el **Cierre de Caja** del día (`pagos.created_at`).
- [ ] **Decisión Fiscal/Legal asentada** en `docs/17-alcance-externo.md` (T49).

### Firma de Conformidad — Gate G16
> **Regla de G16:** *Sin acta firmada no se publica; se posterga la salida, no se recorta.*

- **Decisión de salida:** [ ] APROBADA PARA PUBLICACIÓN  |  [ ] POSTERGADA  
- **Fecha y hora:** ____ / ____ / 2026 — ____:____ (`America/La_Paz`)  
- **Responsable técnico (Einar):** ___________________________  
- **Validación de producto / Dueño:** ___________________________