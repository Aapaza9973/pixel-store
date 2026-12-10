# 23 — Tablero Kanban del equipo

Tablero de trabajo del Sprint 3 en formato Kanban, con límite de trabajo en
curso (WIP). Reemplaza la lectura de la planilla como tablero: el estado real
sigue en `Doc requerimientos/Backlog Sprint 3.xlsx`, pero acá se ve el flujo.

**Corte**: 2026-12-09.
**Fuente de estado**: `docs/18-plan-sprint-3.md` y `TECH_DEBT.md`.

---

## Columnas y límites

| Columna | Qué contiene | Límite WIP |
|---|---|---|
| **Backlog** | Tareas priorizadas, sin dueño asignado todavía | Sin límite |
| **Listo** | Tarea con criterio de aceptación escrito y dependencias resueltas | 4 |
| **En curso** | Alguien trabaja en esto hoy | 3 por persona |
| **En revisión** | Código escrito, espera test en verde o revisión | 2 |
| **Hecho** | Test en verde, Pint limpio y documento actualizado | Sin límite |

**Regla del límite**: si "En curso" está lleno, no se empieza una tarea nueva.
Primero se termina o se devuelve al backlog. Es la regla que evita el trabajo a
medias.

---

## Flujo de una tarea

```text
Backlog → Listo → En curso → En revisión → Hecho
```

**Para pasar a Listo** hacen falta tres cosas:
1. Criterio de aceptación escrito (qué se ve cuando está bien).
2. Dependencias resueltas y anotadas.
3. Archivos que se van a tocar, aunque sea aproximados.

**Para pasar a Hecho** se aplica la Definition of Done de
`skills/crud-module.md`, más lo de este sprint:
- [ ] Tests nuevos en verde y suite completa en verde.
- [ ] `./vendor/bin/pint --test` sin hallazgos.
- [ ] CI de GitHub en verde (`.github/workflows/tests.yml`).
- [ ] Documento o `TECH_DEBT.md` actualizado si cambió el alcance.

---

## Tablero al 2026-12-09

### En curso

| Tarea | Dueño | Nota |
|---|---|---|
| T02 · Cotización escrita y contrato del proveedor de cobro | Jose | Dependencia externa; el código está listo |
| T03 · Homologación de `get-checkout-status` | Alvaro | Falta proveedor real: sandbox sin `status_url` |
| T04 · Homologación del retorno de pago | Jose | Falta cobro real de Bs 0,10–1 |

### En revisión

| Tarea | Dueño | Qué falta |
|---|---|---|
| Cabeceras de seguridad + tests | Alvaro | Verificación en navegador hecha; falta commit |
| CI de tests y Pint | Alvaro | Verificado en local; falta verlo en GitHub |
| Cotización pública + avisos por correo | Alvaro | 19 tests en verde; falta commit |

### Listo

| Tarea | Por qué está listo |
|---|---|
| Test de accesibilidad del catálogo | Ya escrito y en verde con este sprint |
| Documento de modelo de calidad (ISO 25010) | Ya escrito con este sprint |
| Bajar baseline de PHPStan por módulo | Alcance claro: un módulo por vez |

### Backlog

| Tarea | Motivo para no empezar |
|---|---|
| T28 · Validación en Rich Results | Necesita URL publicada |
| T31 · Alta en Search Console | Necesita cuenta externa |
| T40 · Compra real E2E en producción | Necesita servidor desplegado |
| CSP estricta con nonce | Depende de sacar 25 handlers en línea |
| Interfaces para servicios (`Contracts/`) | Toca 20 clases; se hará solo para PagosYa |

### Hecho (últimas)

| Tarea | Fecha |
|---|---|
| CI de tests y Pint (local) | 2026-12-09 |
| Cabeceras de seguridad | 2026-12-09 |
| Cotización pública y enlace con token | 2026-12-08 |
| Aviso interno de cotización web | 2026-12-08 |

---

## Métricas de flujo

Se miden por tarea, con fecha de entrada y salida de cada columna.

| Métrica | Qué responde | Cómo se calcula |
|---|---|---|
| **Lead time** | Cuánto tarda una tarea de punta a punta | Fecha Hecho − fecha Backlog |
| **Cycle time** | Cuánto tarda el trabajo real | Fecha Hecho − fecha En curso |
| **Throughput** | Cuántas tareas se cierran por semana | Conteo de pasos a Hecho |
| **WIP** | Cuánto trabajo hay abierto | Conteo de la columna En curso |

**Línea base del Sprint 3**: 42 de 49 tareas cerradas al 2026-12-07, 89 de
108 h. Esas fechas salen del cronograma, así que el cycle time se puede calcular
hacia atrás para las tareas ya cerradas.

**Primer objetivo**: que "En curso" no pase de 3 tareas por persona durante una
semana completa.

---

## Relación con Scrum

El equipo ya trabaja por sprints con backlog y revisión (`docs/12-demo-retro-sprint2.md`).
Kanban agrega dos cosas que faltaban:
1. **Límite de WIP** visible, para no abrir tareas que nadie va a terminar.
2. **Métricas de flujo** (lead time, cycle time) además de horas estimadas.

No reemplaza el sprint: el sprint fija el alcance, el tablero ordena el día.
