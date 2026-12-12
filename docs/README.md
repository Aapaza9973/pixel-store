# 📚 Documentación Técnica — Pixel Store

Índice maestro de toda la documentación del proyecto.

---

## 🚀 Para empezar

| # | Documento | Descripción |
|:-:|---|---|
| 01 | [Instalación](01-instalacion.md) | Setup paso a paso, requisitos y troubleshooting |
| 02 | [Arquitectura](02-arquitectura.md) | Stack, capas, servicios y decisiones técnicas |
| 03 | [Base de datos](03-base-de-datos.md) | 60 tablas al 2026-12-06, relaciones, seeders y modelo EAV |

---

## 🔐 Seguridad

| # | Documento | Descripción |
|:-:|---|---|
| 04 | [Roles y permisos](04-roles-permisos.md) | Matriz de Spatie, roles y permisos por módulo |

---

## 📦 Sprints

| # | Documento | Descripción | Estado |
|:-:|---|---|:-:|
| 05 | [Sprint 1 — Inventario](05-sprint-01.md) | Módulo de inventario completo | ✅ Completado |
| 06 | [Sprint 2 — POS y Cotizaciones](10-qa-final-sprint2.md) | Cierre y QA del sprint (POS, caja, reportes) | ✅ Completado |
| 07 | [Testing](07-testing.md) | Cómo correr y escribir tests | ✅ |
| 08 | [Despliegue](08-despliegue.md) | Producción, backups, CI/CD | ✅ |
| 09 | [Roadmap](09-roadmap.md) | Fases 1-6 del proyecto | ✅ |
| 10 | [Manual de usuario](10-manual-usuario.md) | Guía del POS, catálogo, inventario y caja | ✅ |
| 18 | [Plan de cierre Sprint 3](18-plan-sprint-3.md) | T41–T49, gates G9–G16 y cut-off de G9 · 42 de 49 tareas y 89 de 108 h al 2026-12-07 | 🚧 En ejecución |
| 19 | [Decisión de cobro Sprint 3](19-decision-cobro-sprint-3.md) | Opciones de cobro en Bolivia, comisión, plazo y requisitos para G9 | 📝 Borrador |
| 20 | [Plantilla de decisiones D1](20-plantilla-decisiones-d1.md) | Las cinco decisiones que cierran antes del cut-off de D1 | 📝 Plantilla |
| 21 | [Inventario de secretos](21-inventario-secretos.md) | Credenciales, dónde viven y cómo se rotan (T37) | ✅ |

---

## 🧪 Calidad y proceso

| # | Documento | Descripción | Estado |
|:-:|---|---|:-:|
| 22 | [Modelo de calidad ISO 25010](22-modelo-calidad-iso-25000.md) | Los ocho atributos de calidad con su evidencia real y su brecha | ✅ |
| 23 | [Tablero Kanban](23-tablero-kanban.md) | Columnas, límite de WIP y métricas de flujo del Sprint 3 | ✅ |
| 24 | [Análisis de impacto del POS](24-analisis-impacto-pos.md) | Problema, impacto y consecuencia de las pantallas de mostrador | ✅ |
| 25 | [Cuatro fases de la usabilidad](25-cuatro-fases-usabilidad.md) | Información, estructura, iconografía y prueba, más la práctica de User Inyerface | ✅ |
| 26 | [Prueba de usabilidad](26-prueba-usabilidad.md) | Protocolo y planilla de la fase 4: 5 personas, 3 tareas, satisfacción | 📝 |
| 27 | [Catálogo público](27-catalogo-publico-usabilidad.md) | Análisis de impacto del comprador, imágenes, checkout y estado vacío | ✅ |

> El cierre del Sprint 2 se documentó dentro de `10-qa-final-sprint2.md`; no existe
> un archivo `06-sprint-02.md`. El manual de usuario es `10-manual-usuario.md` y
> convive con ese cierre, igual que `09-roadmap.md` y `09-hu-pos.md`.

---

## 🗂️ Convenciones de esta documentación

- Todos los documentos están en **Markdown**
- Se versionan junto con el código en Git
- Cada archivo es **autocontenido** pero enlaza a otros cuando aplica
- Se actualizan al cerrar cada sprint
- Los diagramas usan **Mermaid** (GitHub los renderiza)

---

## 🔗 Enlaces externos

- [Repositorio GitHub](https://github.com/tienda-de-pixeles/pixel-store)
- [README principal](../README.md)
- [Convenciones para IA](../AGENTS.md)
