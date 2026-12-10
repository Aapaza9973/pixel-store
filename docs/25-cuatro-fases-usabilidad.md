# 25 — Las cuatro fases de la usabilidad

Cuatro fases de la ingeniería de usabilidad de la clase (07/12/2026), aplicadas
a Pixel Store. Cada fase dice qué se definió, dónde está y qué falta.

**Corte**: 2026-12-10.

---

## Fase 1 — Necesidades de información del usuario

**Qué se definió**: qué datos necesita cada rol para hacer su trabajo.

| Rol | Necesita | Dónde está |
|---|---|---|
| Cajero | Productos con precio y stock, medios de pago, series, cliente rápido | Punto de Venta (`/admin/ventas/create`) |
| Vendedor web | Pedidos, cotizaciones, devoluciones | Pedidos web, Cotizaciones, Devoluciones |
| Encargado de inventario | Stock por ubicación, alertas, series, recepciones | Inventario, Alertas, Números de serie |
| Administrador | Métricas del día, reportes, usuarios y permisos | Dashboard, Reportes, Usuarios |
| Comprador | Catálogo, ficha, carrito, checkout, estado del pedido | `/`, `/catalogo`, `/catalogo/checkout`, `/mi-pedido` |

**Evidencia**: los requisitos están en `Doc requerimientos/` y en las historias
de usuario de `docs/09-hu-pos.md`.

**Falta**: no hay una tabla de «dato → rol → pantalla» firmada por el cliente.

---

## Fase 2 — Estructura de la información

**Qué se definió**: la navegación del panel y del catálogo.

- Panel: sidebar con 5 grupos y 23 entradas — Operación (9), Catálogo e
  inventario (7), Comercial (3), Finanzas (2), Administración (2).
- Catálogo público: home, catálogo con filtros, ficha de producto, favoritos,
  carrito, checkout, mi pedido y páginas legales.
- El árbol completo de rutas está en `php artisan route:list` y en
  `docs/02-arquitectura.md`.

**Evidencia**: `resources/views/layouts/app.blade.php` y
`resources/views/layouts/public.blade.php`.

**Falta**: el grupo Operación mezcla Punto de Venta, Caja y Devoluciones. Ver
`docs/24-analisis-impacto-pos.md`, problema 5.

---

## Fase 3 — Iconografía y simbología

**Qué se definió**: una sola identidad visual para panel y tienda.

- Paleta de superficies oscuras y dos tipografías: Space Grotesk para títulos y
  Chakra Petch para datos. Escrito en `docs/design/obsidian-cyber-grid.md` y en
  `skills/frontend-design.md`.
- Los íconos del sidebar son SVG en línea, todos del mismo trazo.
- Color con significado fijo: rojo para error y peligro, verde para éxito,
  ámbar para advertencia.
- Los importes usan siempre el mismo formato (`Bs 1.850,00`) vía
  `App\Support\Dinero`.

**Falta**: no hay un catálogo de íconos con su nombre y su significado. Un ícono
nuevo se elige sobre la marcha.

---

## Fase 4 — Prueba de la estructura e iconografía integradas

**Qué se probó**:

| Prueba | Qué vigila | Resultado |
|---|---|---|
| `AccesibilidadTest` (4 tests) | Idioma, salto al contenido, `<h1>`, `alt`, etiquetas del login y del buscador | En verde |
| `RendimientoCatalogoTest` (2 tests) | Que el listado no haga consultas de más y que responda dentro del presupuesto | En verde |
| Recorrido en navegador | Catálogo, `/dashboard` y `/admin/inventario` con la CSP nueva | Consola sin errores |

**Falta**: no hay prueba con usuarios reales. Es la fase que la clase pide y la
que todavía no se hizo: 5 personas, 3 tareas, cronómetro y registro de errores.
El protocolo está en `docs/24-analisis-impacto-pos.md`.

---

## Anexo — Práctica de User Inyerface

Se recorrió `https://userinyerface.com/` hasta el primer formulario. Patrones
hostiles que aplica la página, y qué hace Pixel Store:

| Patrón hostil de User Inyerface | Pixel Store |
|---|---|
| Botón «NO» grande y la acción real escondida en un enlace «HERE» | No: el botón primario ejecuta la acción que nombra |
| Cronómetro corriendo para meter presión | No |
| Pestañas 1–4 que parecen pasos pero no navegan | No: el stepper del POS es un botón y valida antes de saltar |
| Campo de contraseña con el texto de ayuda dentro del valor | No: el placeholder no se envía |
| Correo partido en dos campos con «@» fijo y la palabra «other» dentro | No: un solo campo `email` |
| Enlace «I do not accept the Terms & Conditions» para aceptar | No hay doble negativa, pero tampoco hay aceptación: el checkout solo enlaza los términos |
| «Next» es un enlace, «Cancel» un botón, «Reset» otro enlace | No: mismas acciones, mismos controles |
| Mensajes que se contradicen («must have at least 1 cyrillic» y «can have at least 1» a la vez) | No: una regla por mensaje, en español |

**Lección para la entrega**: los ocho patrones son la lista de lo que no hay que
hacer. El sistema actual no los repite; el riesgo está en las pantallas nuevas
si nadie revisa el formulario antes de publicarlo.
