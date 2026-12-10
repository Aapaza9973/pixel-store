# 26 — Prueba de usabilidad (fase 4)

Protocolo y planilla de la fase 4 de la ingeniería de usabilidad: probar la
estructura y la iconografía ya integradas, con personas. Es la parte que faltaba
en `docs/25`. Esta prueba **no está hecha**: este documento es para hacerla y
anotar el resultado.

**Corte**: 2026-12-10.

---

## Qué se mide

| Medida | Cómo | Objetivo |
|---|---|---|
| Tiempo por tarea | Cronómetro desde que se da la consigna hasta que termina | Vender 1 producto en menos de 60 s |
| Tasa de error | Errores que el participante corrige por su cuenta ÷ tareas | Menos de 20 % |
| Ayudas | Veces que pide ayuda o pregunta «¿y ahora?» | Cero en la tarea 1 |
| Satisfacción | 5 preguntas con escala 1 a 5 | Promedio 4 o más |

## Participantes

Cinco personas que **no** hayan visto el panel. Mezcla sugerida: 2 cajeros, 1
vendedor, 1 encargado de inventario, 1 administrador.

## Tareas

1. **Vender un producto en efectivo.** Consigna: «Cobrá una venta de un
   producto por Bs 100 en efectivo».
2. **Dar de alta un producto.** Consigna: «Cargá un producto nuevo con
   categoría, precio y stock inicial 5».
3. **Cerrar la caja del turno.** Consigna: «Cerrá la caja del turno con el
   efectivo contado».

No se ayuda durante la tarea. Si la persona se traba, se anota dónde y se espera
30 segundos.

## Planilla

Copiar una fila por participante y tarea.

| Fecha | Participante | Tarea | Tiempo | Errores | Ayudas | ¿Terminó? | Dónde se trabó |
|---|---|---|---|---|---|---|---|
| | | 1 | | | | | |
| | | 2 | | | | | |
| | | 3 | | | | | |

## Preguntas de satisfacción

Después de las tareas, escala 1 (muy en desacuerdo) a 5 (muy de acuerdo):

1. Encontré rápido lo que necesitaba.
2. Los nombres de los botones dicen lo que hacen.
3. Los mensajes de error me dijeron cómo corregir.
4. Pude trabajar sin pedir ayuda.
5. Volvería a usar el sistema mañana.

## Señales que ya se miden sin personas

Tres cosas no necesitan una prueba con usuarios porque salen de la base o de los
tests:

- `php artisan ux:auditar` — altas sin precio o sin categoría, productos bajo el
  umbral, alertas sin leer, pedidos web abandonados, devoluciones frenadas y
  tasa de ventas canceladas. Es la medición del análisis de impacto.
- `tests/Feature/RendimientoCatalogoTest.php` — que el catálogo no haga
  consultas de más y responda dentro del presupuesto.
- `tests/Feature/NavegacionPanelTest.php` — que el menú tenga 8 grupos y que
  Punto de Venta encabece las tareas de mostrador.

## Criterio para cerrar la fase 4

La fase se cierra cuando las tres tareas tienen planilla y el promedio de
satisfacción es 4 o más. Si la tarea 1 pasa de 60 segundos, se cambia primero el
flujo del POS y se vuelve a probar con otras dos personas.
