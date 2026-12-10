# 22 — Modelo de calidad (ISO/IEC 25010)

Mapa entre los ocho atributos de calidad de ISO/IEC 25010 y la evidencia real
del proyecto. Sirve para dos cosas: saber qué ya está cubierto y qué falta
medir. El tema viene de la materia Desarrollo de Software 2 (norma ISO 25000).

**Corte**: 2026-12-09.

---

## Resumen

| Atributo | Estado | Evidencia principal | Qué falta |
|---|---|---|---|
| Adecuación funcional | ✅ Fuerte | 648 tests, 2.668 assertions | Casos de borde del POS en navegador |
| Eficiencia de desempeño | 🟡 Parcial | Índices GIN, `lockForUpdate`, presupuesto del catálogo | Sin prueba de carga simultánea |
| Compatibilidad | 🟡 Parcial | PostgreSQL 18, PDF A4 y ticket 80 mm | No se probó en otros navegadores |
| Usabilidad | 🟡 Parcial | Enlace de salto, `aria-label`, foco visible | Sin auditoría manual ni contraste medido |
| Fiabilidad | ✅ Fuerte | Transacciones, webhook idempotente, backups | Sin monitoreo en servidor real |
| Seguridad | ✅ Fuerte | Policies, rate limit, HMAC, CSP y HSTS | Falta nonce en la CSP |
| Mantenibilidad | ✅ Fuerte | 20 servicios, contrato `PasarelaPago`, Pint y PHPStan bloqueables | 59 errores todavía silenciados por el baseline |
| Portabilidad | 🟡 Parcial | Instalación documentada, `.env.example` | Depende de PostgreSQL y de `pg_dump` |

---

## 1. Adecuación funcional

**Qué mide**: si el sistema hace lo que promete, con resultados correctos.

**Evidencia**
- `php artisan test`: **648 tests, 2.668 assertions** en 181 s sobre la base
  de test (2026-12-09). El job de CI la corre desde cero con migraciones.
- Un test por criterio de aceptación en los módulos críticos: venta atómica,
  devolución, cierre de caja, cupones, envío, cotización pública y webhook.
- `Venta100ConcurrenciaTest` corre 100 procesos reales para demostrar que no
  hay sobreventa.

**Brecha**: la UI con Alpine (modal de serie, multi-pago, carrito) se valida por
contrato de datos, no en navegador. Es el hueco que la suite PHP no tapa.

---

## 2. Eficiencia de desempeño

**Qué mide**: tiempos de respuesta y uso de recursos.

**Evidencia**
- Índices GIN con `pg_trgm` para búsqueda difusa en el catálogo.
- Paginación en todos los listados del panel.
- `lockForUpdate` selectivo: no bloquea más filas de las necesarias.
- **Presupuesto del catálogo** en `tests/Feature/RendimientoCatalogoTest.php`:

| Página | Tope de consultas | Tope de tiempo |
|---|---|---|
| Listado `/catalogo` | 60, igual con 3 o con 28 productos | 3.000 ms |
| Ficha `/producto/{slug}` | 40 | 3.000 ms |

La prueba compara la cantidad de consultas con 3 productos y con 28: si
aparece un N+1, falla. El tope de tiempo es ancho porque el runner de CI es más
lento; sirve para atajar una regresión grave, no para medir milisegundos.

**Brecha**: sin prueba de carga con muchos usuarios a la vez y sin medición de
tiempos en un servidor real.

---

## 3. Compatibilidad

**Qué mide**: convivencia con otros sistemas y entornos.

**Evidencia**
- PDF A4 y ticket de 80 mm desde el mismo dato.
- Correos en HTML que abren en clientes de correo comunes.
- Webhook compatible con el contrato de PagosYa (firma HMAC-SHA256).

**Brecha**: el catálogo se revisó solo en Chromium. No hay prueba en Firefox ni
Safari.

---

## 4. Usabilidad

**Qué mide**: si la persona logra su tarea sin fricción.

**Evidencia**
- Enlace "Ir al contenido" y `<main id="contenido" tabindex="-1">` en el panel y
  en el catálogo.
- `aria-label` en botones de solo ícono; `sr-only` en el buscador del header.
- Foco visible (`focus-visible`) en los controles principales.
- Mensajes de error en español debajo de cada campo.
- `AccesibilidadTest` (6 tests) vigila idioma, salto, `<h1>`, `alt` y etiquetas.

**Brecha**: no hay auditoría manual con lector de pantalla ni medición de
contraste.

---

## 5. Fiabilidad

**Qué mide**: si el sistema sigue funcionando cuando algo falla.

**Evidencia**
- `DB::transaction()` en cada operación multi-tabla.
- Webhook idempotente: `UNIQUE (proveedor, evento_id)` en `pago_eventos`.
- El retorno del navegador **no** acredita nada; solo el webhook firmado.
- `php artisan backup:database` con `pg_dump` + gzip y restore probado.
- Avisos por correo en modo best-effort: un SMTP caído no revierte la venta.

**Brecha**: el backup nunca corrió en un servidor de producción.

---

## 6. Seguridad

**Qué mide**: confidencialidad, integridad y resistencia a abuso.

**Evidencia**
- 11 policies con un método por acción y `authorizeResource` en los controladores.
- Middleware `can:` en las rutas sensibles.
- Login con 5 intentos por minuto por `email + IP`; cuenta inactiva no obtiene sesión.
- Webhook con firma HMAC sobre el cuerpo crudo.
- Token de 48 caracteres con `hash_equals` en `/mi-pedido` y en la cotización pública.
- Cabeceras nuevas: CSP, `X-Frame-Options: DENY`, `Referrer-Policy` y HSTS
  (`SecurityHeaders`, 8 tests).
- `docs/21-inventario-secretos.md` con el procedimiento de rotación.
- CI con `composer audit`, `npm audit` y gitleaks (todavía no bloqueantes).

**Brecha**: la CSP todavía permite `'unsafe-inline'` y `'unsafe-eval'` porque hay
handlers en línea y Alpine. Cerrarla pide nonce y sacar los `onsubmit`.

---

## 7. Mantenibilidad

**Qué mide**: cuánto cuesta entender y cambiar el código.

**Evidencia**
- 20 servicios con una responsabilidad cada uno; controladores finos.
- El borde de cobro depende del contrato `App\Contracts\PasarelaPago`, no de la
  clase concreta: cambiar de proveedor es cambiar una línea del
  `AppServiceProvider` (principio de inversión de dependencias).
- Pint bloqueante en CI: 385 archivos sin hallazgos.
- PHPStan nivel 5 con `larastan`: **0 errores y sin baseline**. Se corrigieron
  122 errores el 2026-12-09: los 63 visibles y los 59 que tapaba
  `phpstan-baseline.neon`, que ya no existe.
- `TECH_DEBT.md` con cada deuda, su motivo y cuándo arreglarla.
- Reglas escritas: `AGENTS.md`, `skills/crud-module.md`, `skills/hu-development.md`.

**Cierre (2026-12-09)**: el baseline de 547 líneas se borró. Los 59 errores que
tapaba se corrigieron con `@property` y genéricos en las relaciones
(`ProductoAtributo`, `Ubicacion`, `StockUbicacion`, `Favorito`,
`OrdenCompraDetalle`), campos explícitos al crear productos y usuarios, y
chequeos de nulo donde el tipo no garantizaba el valor.

**En CI**: el job `tests` corre `phpstan analyse` entre Pint y las migraciones,
como paso bloqueante. Falta verlo correr en GitHub.

---

## 8. Portabilidad

**Qué mide**: facilidad para mover el sistema a otro entorno.

**Evidencia**
- `docs/01-instalacion.md` con requisitos y solución de problemas.
- `.env.example` con todas las variables, incluidas las de seguridad.
- Comandos con rutas configurables (`BACKUP_PGDUMP_PATH`).

**Brecha**: PostgreSQL es requisito duro (JSONB, ENUM nativos, `pg_trgm`). Migrar
a otro motor no es un cambio menor.

---

## Anexo — lineamientos de seguridad (clase 8)

Los diez lineamientos de la clase, con lo que hay y lo que no.

| Lineamiento | Estado | Evidencia |
|---|---|---|
| 1. Política explícita | Sí | `docs/21-inventario-secretos.md`, `config/seguridad.php` |
| 2. Evitar un solo punto de falla | Parcial | Endpoint `/salud` para monitoreo externo; falta réplica de base y de aplicación |
| 3. Seguridad en caso de falla | Sí | El webhook sin secreto responde 503 y no acredita |
| 4. Equilibrio seguridad/usabilidad | Sí | Errores en español por campo; sesión de 120 min con aviso |
| 5. Registrar acciones del usuario | Sí | `LogAuditoria`, `docs/17` |
| 6. Redundancia y diversidad | No | Un solo servidor, un solo motor de base, un solo proveedor de correo |
| 7. Validar todas las entradas | Sí | FormRequests y reglas en todos los `store`/`update` |
| 8. Compartimentar activos | Sí | 11 policies y permisos por rol |
| 9. Diseñar para implementar | Sí | Migraciones versionadas, `.env.example`, CI bloqueante |
| 10. Diseñar para la recuperabilidad | Parcial | `backup:database` con restore probado; falta copia fuera del servidor |

**Brecha real**: 6 y 10 dependen de infraestructura, no de código. La copia de
seguridad fuera del servidor y una réplica de lectura son pasos de despliegue.

---

## Cómo se usa este documento

1. Al cerrar un sprint, revisar la fila del atributo que se tocó.
2. Una brecha que se decide atacar se convierte en tarea del backlog con su
   métrica.
3. No se declara "cumple ISO 25010": se declara **qué atributo** está cubierto y
   **con qué evidencia**.
