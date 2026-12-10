# Deuda Técnica — Pixel Store

Registro de deuda técnica identificada durante el desarrollo, con su
prioridad y sprint objetivo.

---

## Corte del Sprint 3 al 2026-12-07

Estado según `Doc requerimientos/Backlog Sprint 3.xlsx` (hoja 2) y
`Doc requerimientos/Cronograma Sprint 3.xlsx` (hoja 3): **42 de 49 tareas
cerradas** y **89 de 108 h**. Las pendientes por dependencia externa son **T01**
(Jose: cotización escrita y contrato del proveedor de cobro) y **T40** (Einar:
compra real E2E en producción, cierre de caja y acta de G16). Las otras 5 tareas
abiertas son T02, T03 y T04 —con el código escrito pero en «En progreso» porque su
criterio incluye la homologación real que depende de T01— y T28/T31 (Rich Results
y Search Console, que se validan con cuentas externas).

En este archivo `[x]` significa **resuelto en código**; no equivale a «Completada»
en el backlog. Por eso T02–T04 están marcadas acá y siguen abiertas allá.

---

## 🔴 Prioridad alta

### Auth — Bloquear login de usuario inactivo de raíz
- [x] Resuelto: `LoginRequest@authenticate` incluye `'activo' => true` en
      `Auth::attempt`, así que una cuenta desactivada no obtiene sesión.
- Un usuario con `activo=false` **podía autenticarse** (`POST /login` → 302 al
  panel); el bloqueo ocurría después, en `CheckUserActive`.
- **Impacto (histórico)**: el usuario despedido obtenía una sesión válida hasta
  que un middleware lo expulsara en la siguiente request.
- **Detectado**: Wave 2 Bloque 3 (commit `a8bdbad`)
- **Cerrado**: bloque de seguridad post-Wave 4 (`tests/Feature/Auth/AuthenticationTest`
  cubre el caso). El mensaje sigue siendo genérico a propósito: revelar
  "cuenta desactivada" en el login permitiría enumerar usuarios.

### Sprint 2 — Modelos pendientes
- [x] Crear modelo `Venta` (tabla `ventas` ya existe en schema)
- [x] Crear modelo `CierreCaja` (tabla `cierres_cajas` ya existe en schema)
- [x] Descomentar relaciones `ventas()` y `cierresCaja()` en `app/Models/User.php`
- **Cerrado**: los modelos ya existen y `User::ventas()` quedó descomentada
  (`cierresCaja()` ya estaba activa).

---

## 🟡 Prioridad media

### Bug — Ruta `/alertas` duplicada en `routes/web.php`
- [x] Eliminar la declaración duplicada de `alertas.index`.
- **Cerrado**: eliminada la duplicada fuera del grupo `user.has.role`; la ruta
  queda protegida por el middleware correcto. La autorización real la sigue
  resolviendo `AlertaStockPolicy` vía `authorizeResource`.
- **Detectado**: Wave 2 Bloque 2 (commit `bc621e1`)

### Refactor — `app/Models/MovimientoStock.php`
- [x] `declare(strict_types=1)`
- [x] PHPDoc con `@property`
- [x] `HasFactory`
- [x] Scopes (`porTipo`, `enRango`)
- [x] Helpers `esEntrada()` / `esSalida()`

**Cerrado (2026-11-16)**: el modelo ya cumple el patrón; no quedaba nada por hacer.

### Refactor — Servicios de inventario consolidados
- [x] Unificar `InventarioService` (métricas de solo lectura) dentro de
      `InventoryService` (mutación de stock).
- **Cerrado**: `resumen()` se movió a `InventoryService`; `InventarioService.php`
  fue eliminado; `InventarioController` y `DashboardController` ahora inyectan
  `InventoryService`.
- **Motivo**: dos clases para el mismo dominio (español vs inglés) violaban la
  regla "no mezclar idiomas". El usuario eligió `InventoryService` como canónico.

### Tailwind — dependencia `@tailwindcss/vite` (v4) colgada + plan de migración
- [x] Decidir y ejecutar una de las dos rutas (ver plan abajo).
- **Cerrado (2026-11-16)**: `package.json` ya no declara `@tailwindcss/vite`; el build usa Tailwind v3 vía PostCSS. No hay migración pendiente.
- **Situación**: `package.json` declara `@tailwindcss/vite@^4.3.3` **y**
  `tailwindcss@^3.1.0`. El build real usa **Tailwind v3** vía `postcss.config.js`
  + `tailwind.config.js` (config v3 con `theme.extend`); `vite.config.js` **no**
  importa `@tailwindcss/vite`, así que el plugin v4 está **instalado pero inactivo**.
- **Conclusión**: el sistema Obsidian Cyber Grid ya está implementado como
  `theme.extend` de v3 (colores, tipografía, borderRadius en `tailwind.config.js`),
  por lo que **no requiere migrar a v4**.
- **Plan (recomendado: opción A)**:
  - **A. Quedarse en v3**: quitar `@tailwindcss/vite` de `devDependencies`
    (`npm uninstall @tailwindcss/vite`) para eliminar la ambigüedad. Cero riesgo.
  - **B. Migrar a v4** (solo si se necesita el engine nuevo): reemplazar
    `tailwindcss` + `@tailwindcss/vite`, conectar el plugin en `vite.config.js`,
    migrar `tailwind.config.js` → CSS-first `@theme`, y verificar las clases
    legacy (`slate-*`, `blue-*`) del panel admin no migrado. Esfuerzo alto.
- **Cuándo arreglarlo**: antes de tocar estilos del panel admin o del catálogo.

### Bug — Tabla `telescope_entries` no migrada
- [x] Publicar migración + `php artisan migrate`.
- **Cerrado**: se publicó con
  `php artisan vendor:publish --tag=telescope-migrations` y se ejecutó
  `php artisan migrate`, creando `telescope_entries` (y tablas relacionadas).
- **Detectado**: durante verificación manual del Bloque 3

### Bug — Vista `historial.blade.php` faltante
- [x] Crear `resources/views/admin/usuarios/historial.blade.php`
- Ruta `GET admin/usuarios/{user}/historial` devuelve 500 porque
  `UserController@historial()` hace `view('admin.usuarios.historial')`
  pero la vista no existe.
- **Detectado**: durante tarea 1.1.8 (commit 2e45c07)
- **Cerrado**: Bloque 3 (vista creada + link en `show` + `UserHistorialTest`)

### Código muerto — UserController
- [x] Eliminar alias `historialAccesos()` (sin ruta, sin vista, sin test)
- [x] Eliminar claves duplicadas `'accesos'` y `'logs'` en `show()`
      (la vista solo usa `$ultimosAccesos`)
- **Detectado**: durante auditoría Bloque 0
- **Cerrado**: Bloque 3 (commit `fix(usuarios): crear vista historial`)

### Auditoría — homogeneizar try/catch best-effort
- [x] Verificar que los 3 métodos de `AuditoriaService`
      (`registrarLoginExitoso`, `registrarLogout`, `registrarIntentoFallido`)
      no propaguen excepciones al usuario. Si sus callers (listeners)
      no los protegen, agregar `try/catch + report()` internos.
- [x] Verificar lo mismo en `CheckUserHasRole` middleware
- **Cerrado (2026-11-16)**: los tres listeners (`LogSuccessfulLogin`,
      `LogSuccessfulLogout`, `LogFailedLogin`) y `CheckUserHasRole` envuelven la
      escritura en `try/catch` + `report()`; un fallo de auditoría nunca corta
      el login ni el request.
- **Detectado**: durante tarea 2.B (discrepancia entre la asunción del
  prompt y el código real)
- **Cuándo arreglarlo**: Sprint 2 al refactorizar auditoría

### Config muerta — `RateLimiter::for('login')` sin aplicar
- [x] Eliminar el limiter de `AppServiceProvider` (ninguna ruta aplicaba
      `throttle:login`)
- Definido como `Limit::perMinute(15, 5)` (15 intentos / 5 min) pero **ninguna
  ruta lo usaba**. El límite activo real es de `LoginRequest` (5 intentos / 60 s,
  por `email + IP`).
- **Detectado**: durante tarea 1.1.18 (documentación del flujo de auth)
- **Cerrado**: `2ecdc43` — el limiter ya no existe en el código.

---

### Facturación y pagos — pasarela real pendiente
- [x] **T02 (2026-12-01)**: `config/pagos.php` ya no menciona Stripe/PayPal como
      proveedores (no habilitan cuentas de comercio en Bolivia) y trae las claves
      de **PagosYa**: `PAGOSYA_AMBIENTE`, `PAGOSYA_API_KEY`,
      `PAGOSYA_WEBHOOK_SECRET`, moneda `BOB` y las URLs de sandbox/producción.
- [x] **Guard `PAGOS_MODO`**: `EntornoPagos` corta el request si
      `PAGOS_MODO=simulado` en `production`; el modo simulado acreditaría pedidos
      sin cobrar. En consola no se valida, para no romper migraciones.
- [x] **T44 (2026-12-01)**: webhook `POST /pagos/pagosya/webhook` fuera de CSRF,
      firma `X-PagosYa-Signature` HMAC-SHA256 sobre el cuerpo crudo e
      idempotencia por `UNIQUE (proveedor, evento_id)` en `pago_eventos`.
- [x] **Checkout de PagosYa** (2026-12-01): `PagosYaService` crea el checkout
      hospedado con `amount`, `currency`, `order_id`, `success_url` y
      `cancel_url`, y `pedido.pagar` redirige a `checkout_url`. El pedido sigue
      `Pendiente` hasta el webhook: el retorno del navegador no acredita nada.
- [x] **Monto y moneda en el webhook**: un evento firmado con otro monto u otra
      divisa se registra en `pago_eventos`, no acredita y se loguea como error.
- [x] **T02 esquema (2026-12-08)**: la tabla `pagos` no tenía `proveedor` ni
      `estado_externo` y la migración `*_add_proveedor_to_pagos.php` que pedía la
      tarea no existía. Migración
      `2026_12_08_000001_add_proveedor_y_estado_externo_to_pagos_table.php`:
      `pagos.proveedor` (40, null) dice quién cobró (`pagosya`) y
      `pagos.estado_externo` (40, null) guarda el último estado del proveedor
      (`pending`, `completed`, `expired`…). `referencia` sigue siendo la
      referencia externa (`checkout_id`). El checkout escribe el proveedor; el
      retorno registra el estado externo **sin** acreditar (el interno sigue
      `Pendiente`); el webhook firmado deja `proveedor` + `estado_externo =
      completed` al acreditar. Un cobro del mostrador, una transferencia
      aprobada o el modo simulado quedan en `null` porque no pasaron por
      pasarela. El detalle del pedido web muestra «Cobro en línea» con proveedor,
      referencia externa y estado del proveedor, y avisa «Banco confirmó, webhook
      pendiente» cuando el checkout está `completed` y el pago interno sigue
      `Pendiente`, para conciliar a mano. `PagoProveedorTest` (4) y
      `PedidoWebPagoExternoTest` (4). La tarea sigue «En progreso» en el backlog:
      lo que falta para cerrarla es la homologación real de T01.
- [x] **T03 (2026-12-05)**: `PagosYaService::consultarEstado()` consulta
      `GET get-checkout-status?checkout_id=<uuid>` (query param, según la doc del
      proveedor) y devuelve `EstadoCheckout`
      (`pending` · `processing` · `completed` · `expired` · `failed` ·
      `cancelled`), con monto, moneda y `order_id`. Solo `completed` acredita;
      un estado fuera del contrato no acredita. Un 404, 429, 401 o una caída del
      proveedor se traducen en `DomainException` con mensaje de usuario y log.
      `PagoEstadoCheckoutTest` (13 tests). Falta homologar la consulta contra el
      proveedor real: el sandbox no devuelve `status_url`.
- [x] **T04 (2026-12-05)**: rutas de retorno `pedido.pago.retorno` y
      `pedido.pago.cancelado` como `success_url` / `cancel_url` del checkout. Al
      crear el checkout se guarda el `checkout_id` en `pagos.referencia` con
      estado `Pendiente`; el retorno consulta el estado real y lo muestra, pero
      **no acredita** (solo el webhook firmado), avisa cuando el banco confirmó
      sin webhook y ofrece reintentar cuando el checkout venció. El webhook pasó
      a `updateOrCreate` para marcar `Completado` esa misma fila, y
      `metodosPagoMasUsados` filtra `pagos.estado = 'Completado'`.
      `PagoRetornoTest` (9 tests).
- [x] **T06 / T42 (2026-12-05)**: tabla `comprobantes_pago` + subida pública
      del comprobante de transferencia por token (`pedido.comprobante`). El
      archivo va al disco privado (`storage/app/private`), se aceptan JPG/PNG/PDF
      hasta 5 MB y queda `Pendiente`; un segundo envío rechaza el pendiente
      anterior con motivo. El panel lo descarga por
      `admin.pedidos-web.comprobante` con permiso `ver ventas`.
      `ComprobantePagoTest` (11 tests).
- [x] **T07 / T09 (2026-12-05)**: `ConciliacionService::aprobar/rechazar`.
      Aprobar marca el comprobante, cobra el pedido con
      `VentaService::pagarPedidoWeb` (mismo ingreso que el mostrador) y escribe
      `logs_auditoria` (`aprobar_comprobante`); una segunda aprobación lanza
      `DomainException` y no duplica el ingreso. Rechazar exige motivo, deja el
      pedido en `Pendiente` y audita `rechazar_comprobante`. Un comprobante ya
      revisado no se vuelve a tocar ni si el pedido está pagado o cancelado.
      `ConciliacionComprobanteTest` (7 tests).
- [x] **T08 (2026-12-05)**: botones Aprobar (confirm) y Rechazar (modal con
      motivo) en `admin/pedidos-web/show`, rutas
      `admin.pedidos-web.comprobante.aprobar|rechazar` con permiso `editar ventas`.
      `ConciliacionPanelTest` (7 tests).
- [x] **T47 (2026-12-05)**: `VentaService::pagarPedidoWeb` acepta método y
      referencia y deja **un** `Pago` `Completado` por venta (reutiliza la fila
      del checkout). La aprobación de un comprobante lo registra como
      `Transferencia` (`COMPROBANTE-{id}`), el cobro simulado como `Tarjeta` y
      «Marcar como pagado» como `Efectivo`. `CierreCajaService` y
      `ReporteService::metodosPagoMasUsados` ahora usan `pagos.created_at`
      (fecha contable); los reportes de ventas siguen con `ventas.fecha`.
      `CierreCajaWebTest` (8 tests). El reporte de caja
      (`admin.caja.reporte`) lista las ventas cobradas por `pagos.created_at`
      (no por `ventas.fecha`), muestra la hora del cobro y suma en un pie el
      total listado, que es el mismo número del encabezado. Queda abierto: descripción del método
      «Otro» en caja y la conciliación manual de pagos sin pedido.
- [x] **T48 (2026-12-05)**: los pedidos web usan sus propios permisos: bandeja
      y detalle `ver pedidos`, cobrar/aprobar/rechazar `confirmar pedidos`,
      cancelar `cancelar pedidos` (Admin; el Vendedor no cancela, según
      `docs/04`). El sidebar y los botones siguen el mismo permiso y el modal de
      cancelación ya no se renderiza sin `cancelar pedidos`.
      `PedidoWebPermisosTest` (6 tests).
- [x] **T10–T13 / T43 (2026-12-05)**: `NotificacionPedidoService` envía los cinco
      correos de posventa (pago aprobado, pago rechazado con motivo y enlace,
      pedido cancelado, recordatorio por vencer y aviso interno). La cancelación
      sale desde `VentaService::cancelarPedidoWeb`, así el panel, el enlace del
      comprador y `pedidos:expirar` mandan el mismo correo con su motivo. El
      aviso interno va a `mail.pedidos.destinatario`
      (`MAIL_PEDIDOS_DESTINATARIO`), nunca hardcodeado. `pedidos:recordar` avisa
      6 h antes del vencimiento y marca `ventas.recordatorio_enviado_en` solo si
      el correo salió, para reintentar sin duplicar. Un SMTP caído se reporta y
      no revierte la transición. `PedidoNotificacionesTest` (7 tests).
- [x] **T14–T17 (2026-12-05)**: `/mi-pedido` con número + token de 48 caracteres
      (`hash_equals`, 404 sin token distinto, `throttle:10,1` en lectura y
      `5,1` al cancelar). El checkout guarda `{pedido, token}` en
      `localStorage` y la página permite ver estado, detalle, comprobantes,
      pagar, subir comprobante y cancelar liberando el stock.
      `MiPedidoTest` (7 tests).
- [x] **T18–T23 / T45 (2026-12-05)**: `ventas.tipo_entrega` y `ventas.costo_envio`;
      el envío lo calcula `EnvioService` (retiro 0, tarifa por zona según la
      dirección, fija o gratis desde monto) y se suma al total del pedido, que
      es el mismo número del correo, la página de gracias, el comprobante A4 y
      el cierre de caja. Delivery sin tarifa configurada bloquea el checkout con
      422 en vez de cobrar 0. CRUD de `tarifas_envio` (7 rutas, policy con
      permisos `ver/crear/editar/eliminar tarifas`, seeder con tarifa fija de
      Bs 15). `CheckoutEntregaTest` (6) y `TarifaEnvioTest` (9).
      Queda abierto: el costo del delivery en el checkout usa la tarifa general
      (la zona se resuelve al confirmar) y no hay snapshot de dirección en la
      venta.
- [x] **T33–T36 / T46 (2026-12-05)**: cupones del catálogo. Tabla `cupones`
      (código único, porcentaje/monto, mínimo, usos máximos, vigencia, activo) y
      `ventas.cupon_id` + `ventas.descuento_cupon`. `CuponService` valida código,
      vigencia, usos y mínimo, y rechaza un cupón de monto mayor al total; el uso
      se incrementa con lock **dentro** de la transacción del pedido. El checkout
      aplica el descuento al total (después del envío, sin duplicarlo con el
      descuento por rol) y lo muestra en gracias, correo y comprobante A4. La
      vista previa vive en `POST /catalogo/checkout/cupon` (throttle 20/min) y el
      total real se recalcula al crear la venta. CRUD con 7 rutas, policy y
      permisos `ver/crear/editar/eliminar cupones`; un cupón usado en ventas no
      se elimina (se desactiva). `CuponWebTest` (10) y `CuponAdminTest` (8).
      Queda abierto: el cupón no se puede canjear desde el POS, solo en el
      checkout web.
- [x] **T37 (2026-12-05)**: inventario de secretos en
      `docs/21-inventario-secretos.md` (qué protege cada variable, dónde vive,
      rotación y procedimiento sin tiempo muerto), `.env.example` alineado con
      las variables reales del proyecto y `.gitignore` cubriendo `.env.testing`
      y `.env.*.local`. Queda abierto: `phpunit.xml` todavía lleva la clave de la
      base de tests escrita en el XML (riesgo aceptado: base descartable).
- [x] **T38 (2026-12-05)**: `php artisan backup:database` existe y corre a las
      02:00 (`pg_dump` + gzip de PHP en `storage/app/private/backups`, retención
      por `BACKUP_KEEP_DAYS`, aborta si el volcado queda vacío, aviso opcional
      por correo). Restore probado contra una base descartable: 8,5 MB, 10 s, sin
      errores y conteos idénticos al origen; el procedimiento quedó en
      `docs/08-despliegue.md` y en `Doc requerimientos/Runbook despliegue.md`.
      `BackupDatabaseTest` (2 tests). **Solo local**: nunca corrió en un
      servidor porque no hay entorno de producción desplegado, y la sección
      nueva del runbook (`docs/08` y `Doc requerimientos/Runbook despliegue.md`)
      no fue revisada por una segunda persona. Se cierra T38 recién con el
      primer backup de las 02:00 en el servidor, el restore repetido ahí y la
      revisión firmada.
- [ ] Integrar CUCU / Libélula (SIN) para la factura fiscal.
- **Situación**: sandbox de PagosYa aprobado el 2026-12-01; G9 sigue
  **condicional** hasta la cotización escrita y el alta/contrato. El sandbox no
  devuelve `checkout_url` ni `status_url` y no envía webhooks: el callback real
  solo se puede homologar en producción con un cobro de Bs 0,10 o Bs 1.
- **Riesgo**: una factura emitida en simulación **no tiene validez tributaria**;
  la pantalla lo advierte y el XML lleva `<modo>simulacion</modo>`. Un webhook
  `completed` que llega después de `pedidos:expirar` no revive el pedido (la
  ventana de gracia sigue pendiente).
- **Cuándo arreglarlo**: el checkout cuando G9 cierre; el SIN cuando el negocio
  contrate y entregue las claves.

## 🟢 Prioridad baja

### UX — Usuario sin rol puede ver `/dashboard`
- [x] Resuelto como **decisión de producto**, no como fix: el acceso está
      cubierto por `LoginRedirectTest::test_usuario_sin_rol_accede_al_dashboard_pero_no_al_admin`
      (200 en `/dashboard`, 403 en `/admin/*`).
- **Impacto**: bajo (sin rol no puede operar nada).
- **Nota**: si se decide cerrar `/dashboard`, hay que cambiar ese test y el
      redirect de `panelHome()` a la vez.
- **Detectado**: Wave 2 Bloque 3 (commit `a8bdbad`)

### Middleware en ruta de movimientos
- [x] Agregar `->middleware('can:editar productos')` a la ruta
      `admin.movimientos.salida` en `routes/web.php`
- **Cerrado (2026-11-16)**: la ruta ya tiene el middleware y vive dentro del
      grupo `admin` + `user.has.role`.

**Riesgo residual**: bajo y ya mitigado; la ruta exige `can:editar productos`
desde el cierre.

### Assets — Logo para fondos oscuros
- [x] Generar `pixel-logo-white.png` (isotipo + wordmark blanco)
- **Cerrado (2026-11-25)**: `public/images/logo/pixel-logo-white.png`
  (2218 × 892, fondo transparente) generado desde el logo horizontal con
  `.tools/logo_blanco.php`; el emblema azul se conserva y el wordmark pasa a
  blanco respetando el antialias. Verificado sobre `#0a0e14`.
- El único logo completo (`pixel-logo-horizontal.png`) tiene píxeles oscuros
  → bajo contraste sobre fondos oscuros
- **Detectado**: spike /preview (validación frontend-design)
- **Cuándo arreglarlo**: antes de producción del catálogo público

### PHPStan — fuera del job de CI
- [x] Borrar `phpstan-baseline.neon` y dejar PHPStan en 0 errores
- **Cerrado (2026-12-09)**: se corrigieron los 63 errores visibles y los 59 que
      tapaba el baseline (547 líneas). El archivo ya no existe y la config no lo
      incluye.
- [x] Agregar `phpstan analyse` como paso del job de CI bloqueante
- **Cerrado (2026-12-09)**: paso «Analisis estatico (PHPStan)» en
      `.github/workflows/tests.yml`, entre Pint y las migraciones. Sin
      `continue-on-error`: un error nuevo deja el check en rojo.
- **Pendiente de ver**: todavía no corrió en GitHub.

### CSP — todavía permisiva en scripts
- [ ] Pasar a nonce y quitar `'unsafe-inline'` y `'unsafe-eval'` de `script-src`
- Hace falta sacar 25 handlers en línea (`onclick`, `onsubmit`) de 24 vistas y
  usar Alpine en su lugar
- Alpine 3 evalúa expresiones con `new Function`, así que `'unsafe-eval'` no se
  va sin cambiar a la versión CSP de Alpine
- **Cuándo arreglarlo**: cuando el resto de la seguridad esté cerrado; hoy no se
  rompe nada con la CSP actual

---

## Convención

- Cada ítem debe tener: **descripción clara** + **cuándo arreglarlo**
- Se revisa al inicio de cada sprint
- Los ítems completados se marcan `[x]` acá con su fecha o commit; el repo
  todavía no tiene `CHANGELOG.md`


