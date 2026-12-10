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

## 0. Decisiones que el dueño debe confirmar antes de firmar G16

Lista única de lo que falta decidir por el negocio. Ninguna está firmada: hasta
que lo estén, G16 se posterga (regla del gate: se posterga la salida, no se
recorta). El registro oficial de la firma es `docs/20-plantilla-decisiones-d1.md`
§5; acá queda el consolidado con lo que hoy muestra el sistema.

| # | Qué tiene que confirmar | Estado actual / propuesta | Dónde vive hoy | Preparó | Firmado |
|---|---|---|---|---|:-:|
| 1 | **Plazos de devolución y garantía**: 7 días para devolver, 30 de garantía, 5 días hábiles de revisión, 10 días hábiles de reembolso | Valores **propuestos por el equipo**, sin confirmar. Mientras `POLITICAS_DEVOLUCIONES_CONFIRMADAS` siga en `false`, `/devoluciones` muestra el aviso «Plazos pendientes de confirmación» | `config/politicas.php` (`politicas.*`); se leen en `resources/views/publico/devoluciones.blade.php` y en `resources/views/publico/terminos.blade.php`; ficha D1-5 de `docs/20` | Equipo | ☐ |
| 2 | **Texto legal completo**: Términos y condiciones, Política de privacidad y Política de devoluciones (lectura y aprobación, no solo el enlace) | Redactadas el 2026-12-08 sobre cómo opera hoy el sistema; falta la lectura del dueño. Incluyen el aviso de factura en simulación y de que hoy no hay analítica de terceros | `resources/views/publico/terminos.blade.php`, `privacidad.blade.php`, `devoluciones.blade.php` + `_nav-legal.blade.php`; rutas `legal.*` en `routes/web.php`; enlaces en el pie (`resources/views/layouts/public.blade.php`) y en el checkout (`resources/views/catalogo/checkout.blade.php`); referencia en `docs/17-alcance-externo.md` §7.3 | Equipo | ☐ |
| 3 | **Tarifas de envío y zonas**: cuánto cuesta el delivery y si hay zonas (La Paz / El Alto / provincias) o una tarifa plana; desde qué monto es gratis | Hoy hay **una sola tarifa fija de Bs 15** para delivery y retiro en Bs 0; no hay zonas ni umbral de envío gratis cargado. Es dato editable, no código | Seeder `database/seeders/TarifaEnvioSeeder.php`; tabla `tarifas_envio` con CRUD en `/admin/tarifas-envio` (`App\Http\Controllers\Admin\TarifaEnvioController`); el cálculo lo hace `app/Services/EnvioService.php`; decisión en ficha D1-2 de `docs/20` y en `docs/18-plan-sprint-3.md` (T45: «Decisión pendiente del dueño») | Alvaro | ☐ |
| 4 | **Decisión fiscal**: salir con comprobante interno (factura SIN en modo simulación, marcada como no válida) o postergar la publicación hasta tener proveedor autorizado | Texto de la decisión ya escrito, acta sin firmar. El sistema emite comprobante interno con `<modo>simulacion</modo>` y lo advierte en pantalla y en `/terminos` §7 | `docs/17-alcance-externo.md` §7; `app/Services/FacturacionService.php`; aviso en `/admin/facturacion` y en `resources/views/publico/terminos.blade.php`; ficha D1-5 de `docs/20` y §3 de este checklist | Einar | ☐ |
| 5 | **Destinatario interno**: a qué buzón llega el aviso de pedido nuevo y quién lo atiende (y si va copia al dueño) | Hoy **vacío**: si no se define, cae a `MAIL_FROM_ADDRESS`, que en local es un buzón de ejemplo (`hello@example.com`). Ningún correo real llegaría a una persona | `MAIL_PEDIDOS_DESTINATARIO` en el `.env` del servidor, leído por `config/mail.php` (`mail.pedidos.destinatario`) y usado por `app/Services/NotificacionPedidoService.php` y `app/Mail/PedidoNuevoInterno.php`; inventario en `docs/21-inventario-secretos.md`; ficha D1-3 de `docs/20` | Brandon | ☐ |

**Cómo se cierra**: se decide en la reunión de D1, se firma en `docs/20` §5
y se marca acá. Las otras dos dependencias de G16 no son decisiones del dueño:
**T01** (cotización y contrato del proveedor de cobro, Jose) y **T40** (compra
real end-to-end en producción y cierre de caja, Einar).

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
- [ ] **Consulta de estado de PagosYa homologada:** al 2026-12-08 `get-checkout-status` devuelve **401 `Unauthorized`** incluso con la clave sandbox válida (el `POST …/sandbox-create-checkout` sí responde 201 con esa misma clave), con el `checkout_id` que el propio sandbox emitió y sin cabecera `Authorization`. Detalle y las cinco preguntas al proveedor en `docs/19` §7.2. Sin respuesta, el retorno del checkout no puede confirmar el pago y **T02–T04 no salen de «En progreso»**: esta casilla bloquea G16.
- [ ] **Políticas legales visibles:** Enlaces a Términos y Condiciones, Política de Privacidad y Política de Devoluciones accesibles en el checkout y pie de página (montado el 2026-12-08: `/terminos`, `/privacidad`, `/devoluciones`; falta verificarlo en el servidor).
- [ ] **Plazos de devolución confirmados por el dueño:** los valores de `config/politicas.php` (7 / 30 / 5 / 10 días) los propuso el equipo y siguen provisorios; la página lo advierte mientras `POLITICAS_DEVOLUCIONES_CONFIRMADAS` sea `false`. Sin esta confirmación (ficha D1-5 de `docs/20`) no se firma G16.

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