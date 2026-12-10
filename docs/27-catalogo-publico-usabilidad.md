# 27 — Catálogo público: análisis y correcciones

La misma técnica de análisis de impacto de `docs/24`, aplicada a la tienda
pública. Acá el usuario no es el cajero: es el comprador que llega sin cuenta,
desde el teléfono, y decide en segundos.

**Corte**: 2026-12-10.

---

## Problemas encontrados y qué se hizo

### 1. Muchos productos visibles no tienen foto

- **Problema**: el catálogo muestra 15 productos y todos están sin imagen
  principal. La tarjeta cae en un recuadro gris con el texto «Sin imagen».
- **Evidencia**: medido con `php artisan ux:auditar`, sección «Tienda pública».
- **Impacto** (hipótesis): el comprador no reconoce el producto y no abre la
  ficha. En una tienda de tecnología la foto decide la compra.
- **Consecuencia**: visitas que no se convierten en pedidos.
- **Qué se hizo**: el aviso es explícito, no una imagen rota. Cargar las fotos es
  tarea de contenido, no de código. El número queda a la vista en el informe.

### 2. Las imágenes no declaraban tamaño ni cuándo cargar

- **Problema**: las tarjetas y las miniaturas usaban `<img>` sin `width`,
  `height` ni `loading`.
- **Evidencia**: medido en `catalogo/_card-producto.blade.php` y
  `catalogo/producto.blade.php`.
- **Impacto** (hipótesis): la grilla «salta» mientras bajan las fotos y el
  teléfono descarga todas las imágenes de la página de una vez.
- **Consecuencia**: toques al producto equivocado y espera en datos móviles.
- **Qué se hizo**: `width` y `height` en tarjetas y miniaturas, `loading="lazy"`
  y `decoding="async"`; la foto principal de la ficha carga primero
  (`fetchpriority="high"`).

### 3. El checkout no se podía completar con el teléfono

- **Problema**: los cinco campos se escribían a mano. Sin `autocomplete`, el
  navegador no ofrece el nombre ni el correo guardados, y el teléfono abre el
  teclado de letras para un número.
- **Evidencia**: medido en `catalogo/checkout.blade.php`.
- **Impacto** (hipótesis): cada campo escrito a mano suma entre 5 y 10 segundos;
  en el celular el abandono sube.
- **Consecuencia**: carrito lleno y pedido sin terminar.
- **Qué se hizo**: `autocomplete="name|email|tel|street-address"`,
  `inputmode="tel|email|numeric"` y un ejemplo de formato en NIT/CI, teléfono y
  dirección.

### 4. El botón «Agregar» no avisaba al lector de pantalla

- **Problema**: al agregar, el botón pasaba de «Agregar» a «Agregado» sin
  anuncio. Un lector de pantalla no lo lee si no se le avisa.
- **Evidencia**: medido; no había ningún `aria-live` en las vistas del catálogo.
- **Impacto** (hipótesis): la persona no sabe si el producto entró al carrito y
  toca de nuevo.
- **Consecuencia**: carrito con el mismo producto repetido o abandono.
- **Qué se hizo**: el estado «Agregado» lleva `role="status"`, que se anuncia
  solo.

### 5. El estado vacío ya estaba resuelto

- **Problema del ejemplo de la clase**: una búsqueda sin resultados deja la
  página en blanco.
- **Estado acá**: no pasa. El catálogo muestra «No encontramos productos con esos
  filtros», sugiere ampliar el rango y ofrece **Ver todo el catálogo**.
- **Evidencia**: medido y cubierto por `CatalogoUsabilidadTest`.

---

## Los números, medidos

`php artisan ux:auditar` tiene ahora una sección «Tienda pública»:

```
Visibles en el catálogo: N
Visibles sin imagen: N
Visibles sin descripción: N
Visibles agotados: N
Visibles sin precio: N
```

Sale de la base. Sirve para la defensa del parcial: no es una opinión sobre el
catálogo, es el estado real.

---

## Las cuatro fases en la tienda

| Fase | Estado |
|---|---|
| Necesidades de información | Producto, precio, stock, entrega y forma de pago antes de comprar |
| Estructura | Home → catálogo con filtros → ficha → carrito → checkout → mi pedido |
| Iconografía | Paleta y tipografías de la identidad; precio con formato `Bs 1.234,56` |
| Prueba | `CatalogoUsabilidadTest`, `AccesibilidadTest`, `RendimientoCatalogoTest`; falta la prueba con compradores reales (`docs/26`) |

---

## Qué queda

1. **Fotos**: cargar imagen principal en los 15 productos visibles. Es contenido.
2. **Prueba con compradores**: 5 personas, comprar un producto desde el teléfono,
   cronómetro y planilla de `docs/26`.
3. **Descripciones**: el informe cuenta los visibles sin descripción; una ficha
   sin texto tampoco vende.
