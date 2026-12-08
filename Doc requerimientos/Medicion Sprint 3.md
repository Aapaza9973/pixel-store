# Medición — Sprint 3

Qué se mide hoy en la tienda, dónde vive cada dato y qué falta para cerrar G15.
Verificado contra el código el 2026-12-07; no describe herramientas que el
proyecto todavía no tenga conectadas.

## 1. Evento `purchase`

| Dato | Valor |
|---|---|
| Dónde se emite | `resources/views/catalogo/pedido-estado.blade.php` — la pantalla posterior al pago (pago simulado, retorno del checkout o pedido ya acreditado) |
| Cuándo se emite | Solo cuando `$venta->estado === 'Pagado'`. La página de gracias muestra el pedido recién creado en `Pendiente` y no emite nada |
| Destino | `window.dataLayer.push({ ecommerce: null }, purchase)`; el contenedor de `dataLayer` se inicializa en `layouts/public.blade.php` |
| `transaction_id` | `PS-{id}` |
| `value` / `currency` | Total de la venta (con envío y descuentos ya aplicados) / `BOB` |
| `items` | `item_id`, `item_name`, `price` y `quantity` por línea del pedido |
| Dedupe | `localStorage['pixel_store_purchase_PS-{id}'] = '1'`: recargar la pantalla o volver del checkout no vuelve a contar la venta. Si el navegador bloquea el almacenamiento, se emite igual |

Un pedido cancelado, pendiente o con comprobante sin aprobar no genera `purchase`.
La prueba es `tests/Feature/PurchaseEventTest.php` (3 casos: pago simulado, vuelta
del checkout con pedido pagado y pedido pendiente sin evento).

**Limitación**: el repositorio no incluye el script de GA4/GTM ni un ID de
medición; hoy el evento queda en `dataLayer` para que lo consuma el contenedor que
se configure en producción.

## 2. Atribución UTM

| Dato | Valor |
|---|---|
| Captura | `app/Http/Middleware/CaptureUtm.php`, registrado en el grupo `web` de `bootstrap/app.php` |
| Parámetros | `utm_source`, `utm_medium`, `utm_campaign`, `utm_term`, `utm_content` |
| Regla | Primer toque: si la sesión ya tiene una campaña, una visita posterior no la pisa |
| Persistencia | Columnas `utm_*` (`string(255)`, nullable) en `ventas`, escritas por `VentaService::crearPedidoOnline()` |
| Recorte | Cada valor se recorta a 255 caracteres antes de guardarse |
| Visibilidad | Bloque «Atribución» en `admin/pedidos-web/show` con las claves que tengan valor; si no hay campaña muestra «Sin campaña registrada» |

La prueba es `tests/Feature/UtmAtribucionTest.php` (5 casos: primer toque, pedido
sin UTM, recorte a 255, detalle admin con campaña y sin campaña).

**Limitación**: no hay reporte agregado por campaña. Para leer la atribución hoy
se consulta `ventas.utm_*` en el detalle de cada pedido o con SQL sobre la tabla.

## 3. SEO orgánico (contexto de G15)

- `og:image` por producto: primera imagen de la galería, con fallback al logo
  (`catalogo/producto.blade.php`).
- `BreadcrumbList` y `Product` en JSON-LD dentro de la ficha
  (`tests/Feature/CatalogoSeoTest.php` y `CatalogoPublicoTest`).
- `/sitemap.xml` con productos visibles, categorías con productos y paginación
  del catálogo (`SitemapTest`, 6 casos); `robots.txt` apunta al sitemap y bloquea
  el panel.
- Checkout, favoritos, gracias y estados de pedido siguen con `noindex`.

## 4. Qué no se mide todavía

| Tema | Estado |
|---|---|
| `view_item`, `add_to_cart`, `begin_checkout` | No implementados |
| GA4 / GTM conectado | No: solo existe `dataLayer` |
| Search Console | Pendiente (T31): requiere la cuenta del dueño |
| Validación en Rich Results | Pendiente (T28): se corre con la URL publicada |
| Reporte de campañas por UTM | No implementado |
| Consentimiento de cookies | No implementado; hoy no hay cookies de terceros que lo exijan |

## 5. Cómo verificarlo

```bash
# Evento purchase y atribución
DB_CONNECTION=pgsql DB_DATABASE=pixel_store_test php artisan test --filter="PurchaseEventTest|UtmAtribucionTest"

# Metadatos y sitemap
DB_CONNECTION=pgsql DB_DATABASE=pixel_store_test php artisan test --filter="CatalogoSeoTest|SitemapTest|CatalogoPublicoTest"
```

En el navegador: crear un pedido, pagarlo en modo simulado y revisar en la consola
`window.dataLayer.filter(e => e.event === 'purchase')`; recargar la pantalla y
comprobar que no se agrega un segundo evento. Para la atribución, entrar antes con
`?utm_source=prueba&utm_medium=test` y ver el bloque «Atribución» en el detalle
del pedido del panel.
