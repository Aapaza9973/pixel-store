# 24 — Análisis de impacto del POS

Técnica de la última clase de Desarrollo de Software 2 (07/12/2026): evaluar un
sistema que ya existe, decir **qué problema** tiene cada pantalla, **cuánto
cuesta** en tiempo o esfuerzo y **qué consecuencia** trae. El objetivo no es
listar defectos: es ordenarlos por daño.

**Corte**: 2026-12-10.
**Sistema evaluado**: panel interno, punto de venta (POS) y checkout público.

---

## Cómo se hizo

1. Se recorrió el panel y el catálogo en el navegador y se leyó el código de las
   pantallas involucradas.
2. Cada problema se clasifica en una de dos columnas de evidencia:
   - **Medido**: se puede contar en el código o en una prueba automática
     (pasos, campos, tests que fallan).
   - **Hipótesis**: hace falta una prueba con personas. Se deja escrito el
     protocolo para medirlo.
3. El impacto se escribe con la forma de la clase: *«el X % de los usuarios
   tarda N minutos»*. Cuando el número es una hipótesis, se dice.

Las señales que salen de la base se piden con `php artisan ux:auditar`: altas
sin precio o sin categoría, productos bajo el umbral, alertas sin leer, pedidos
web abandonados, devoluciones frenadas y tasa de ventas canceladas.

Protocolo de medición con personas (5 participantes, 3 tareas, cronómetro) en
`docs/26-prueba-usabilidad.md`: vender un producto, dar de alta un producto y
cerrar caja. Se anota tiempo, errores y si piden ayuda.

---

## Problemas identificados

### 1. El POS obliga a recorrer tres pasos aunque la venta sea de un ítem

- **Problema**: cobrar exige pasar por **Buscar → Carrito → Cobrar**. El
  stepper está en `resources/views/admin/ventas/create.blade.php` y los tres
  pasos no se pueden saltear si el carrito está vacío.
- **Evidencia**: medida. Son 3 pantallas para una venta de un solo producto.
- **Impacto** (hipótesis): 4 de cada 5 ventas son de 1 a 3 ítems; cada venta
  suma 2 clics y 3 a 5 segundos frente a una caja que cobra en una pantalla.
- **Consecuencia**: cola en hora pico y cajeros que memorizan atajos.
- **Cómo medirlo**: cronometrar «vender 1 producto» con 5 usuarios y contar los
  clics del flujo real.

### 2. El alta de producto tiene 15 controles y los errores llegan después de enviar

- **Problema**: `admin/productos/create` pide 15 datos. La validación es del
  servidor (`StoreProductoRequest`): el usuario se entera del error cuando la
  página vuelve.
- **Evidencia**: medida. 15 controles; los `@error` se muestran solo al
  regresar del `POST`.
- **Impacto** (hipótesis): el alta de un producto tarda más de 3 minutos y se
  abandona a la mitad cuando falta un dato obligatorio.
- **Consecuencia**: productos cargados sin foto o sin categoría, y catálogo
  incompleto.
- **Cómo medirlo**: pedir a 5 usuarios dar de alta un producto sin mirar la
  documentación y contar cuántas veces reenvían el formulario.

### 3. La devolución necesita dos personas y no avisa al comprador

- **Problema**: quien atiende el mostrador puede **registrar** o **solicitar**
  una devolución, pero **aprobar** o **rechazar** pide un administrador
  (`DevolucionService::aprobar` / `rechazar`). No hay correo al cliente cuando
  cambia el estado.
- **Evidencia**: medida. Cuatro acciones en el servicio; ninguna manda aviso.
- **Impacto** (hipótesis): una devolución queda en «Pendiente» hasta que el
  administrador entra al panel. El comprador llama para preguntar.
- **Consecuencia**: reclamos repetidos y devoluciones que nunca se cierran.
- **Cómo medirlo**: contar las devoluciones en estado Pendiente con más de 24 h
  y las llamadas registradas en el mismo período.

### 4. El checkout público pide todo a mano y muestra el cupón siempre

- **Problema**: el checkout pide 7 datos (nombre, NIT/CI, teléfono, correo,
  dirección, tipo de entrega, cupón). No hay ayuda de formato ni autocompletado
  del navegador para el NIT/CI, y el campo de cupón aparece aunque el comprador
  no tenga uno.
- **Evidencia**: medida. 7 campos en `resources/views/catalogo/checkout.blade.php`.
- **Impacto** (hipótesis): 1 de cada 3 compradores abandona en el primer intento
  por el campo de dirección o por el cupón.
- **Consecuencia**: pedidos perdidos con el carrito lleno.
- **Cómo medirlo**: tasa de abandono por campo en el servidor (agregar registro
  de errores de validación del checkout) durante una semana.

### 5. El menú lateral tiene 23 entradas en 5 grupos — **cerrado**

- **Problema**: el sidebar tenía un grupo «Operación» con 9 entradas que
  mezclaba **Punto de Venta**, **Caja**, **Devoluciones**, pedidos web y
  cupones: tareas de objetos distintos en la misma lista.
- **Evidencia**: medida sobre `resources/views/layouts/app.blade.php`.
- **Impacto** (hipótesis): en hora pico, 1 de cada 10 accesos cae en la pantalla
  equivocada.
- **Consecuencia**: tiempo perdido y cierres de caja abiertos por error.
- **Arreglado (2026-12-10)**: 8 grupos de 4 entradas como máximo — Inicio (1),
  Ventas (4), Pedidos web (4), Catálogo (3), Inventario (4), Comercial (3),
  Finanzas (2) y Administración (2). Punto de Venta encabeza Ventas.
  `tests/Feature/NavegacionPanelTest.php` lo vigila.

---

## Lo que la clase marca como problema y acá no pasa

| Problema del ejemplo | Estado en Pixel Store |
|---|---|
| «Registrar Nueva Venta» escondido en un submenú | No: es la segunda entrada del sidebar y la primera de Operación |
| Alta de producto sin validar precio ni stock | No: precio y umbral son obligatorios y el stock inicial pasa por `InventoryService` |
| No hay alerta cuando el stock está bajo | No: hay umbral por producto, tabla de alertas y contador sin leer en el header |

Esa tabla sirve para la defensa del parcial: muestra que se evaluó el sistema y
que los tres problemas del ejemplo no se repiten.

---

## Orden de ataque propuesto

1. **Devoluciones sin aviso**: el costo es de negocio (reclamos), no de diseño.
2. **POS de tres pasos**: se arregla con un modo «cobro rápido» de una pantalla.
3. **Checkout**: quitar el cupón a un desplegable y agregar formato al NIT/CI.
4. **Alta de producto**: dividir en dos pasos con validación en vivo.
5. **Menú**: separar Caja y Devoluciones de Punto de Venta.
