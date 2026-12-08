# 14 — Sprint 4: facturación, reportes avanzados y auditoría

**Fecha**: 2026-11-16
**Estado**: ✅ cerrado en modo simulación · 🟡 PagosYa en integración (sandbox aprobado 2026-12-01) · ⏳ resto de integraciones externas pendientes
**Suite (2026-11-26)**: 457 tests passing (1.888 assertions) · 202 rutas

---

## ✅ Entregado

| Bloque | Alcance | Evidencia |
|---|---|---|
| Facturación electrónica | `FacturacionService` (emitir/anular), `admin/facturacion`, CUF + XML simulados | `FacturacionTest` (5) |
| Pagos en línea | Pasarela simulada `pedido.pagar` con token, registra `pago` e `ingreso` | `PagoPedidoTest` (3) |
| Reportes avanzados | Comparativa mensual con variación; utilidad y antigüedad ya estaban en Indicadores | `ReporteComparativaTest` (2) |
| Auditoría | `admin/auditoria` con filtros (acción, usuario, fechas) y export CSV | `AuditoriaPanelTest` (4) |
| Proveedores / OC | Ya existían (PDF y recepción) | `OrdenCompra*Test` |

---

## 🔐 Decisiones

### La factura usa el esquema real del SIN, no uno propio

`facturas_electronicas` ya existía en `database/schema/pgsql-schema.sql` con
`cuf`, `cufd`, `xml_path`, `respuesta_sin` y el enum
`enum_factura_estado ('Pendiente','Emitida','Anulada','Error')`. La emisión
interna solo agregó `user_id` y `xml`; no se duplicó la tabla ni se inventó otro
estado.

### Emisión simulada, contrato definitivo

`FacturacionService` genera número correlativo (`F-2026-000001`) y un CUF de 49
caracteres derivado de hash, y guarda un XML con la venta. Cuando exista
credencial de CUCU/Libélula, se reemplazan `generarCuf()` y el envío, sin tocar
controladores ni vistas.

### Ingresos sin usuario

Un pedido web lo paga el comprador, no un empleado: la migración
`2026_11_16_000004` quita el `NOT NULL` de `ingresos.user_id`. Antes el cobro
online de invitados fallaba en la FK.

### Pago simulado explícito

`config/pagos.php` define `modo = simulado|produccion`. En `produccion` las
rutas responden 404 hasta que exista la pasarela: es preferible un 404 a un
cobro falso presentado como real. La pantalla avisa "Modo simulación".

**Actualizado (T02, 2026-12-01)**: el modo simulado ya no puede arrancar en
producción. `EntornoPagos` valida `PAGOS_MODO` al inicio de cada request web y
lanza una excepción si el entorno es `production` y el modo no es `produccion`.
La validación no corre en consola, así que `migrate`, `config:cache` y los
despliegues siguen funcionando.

---

## ⏳ Pendiente (requiere terceros)

1. **Pasarela de pago**: el proveedor elegido es **PagosYa** (`docs/19`), con
   sandbox aprobado el 2026-12-01. Ya están la configuración (`config/pagos.php`
   con `PAGOSYA_AMBIENTE`, `PAGOSYA_API_KEY` y `PAGOSYA_WEBHOOK_SECRET`) y el
   webhook `checkout.completed` con firma HMAC-SHA256 e idempotencia por
   `pago_eventos` (T02 y T44). El checkout lo crea `PagosYaService` y
   `pedido.pagar` redirige a `checkout_url`; el webhook exige que el **monto y la
   moneda** del evento coincidan con el pedido antes de acreditar. La consulta de
   estado (`PagosYaService::consultarEstado`, T03) cubre el caso en que el
   webhook no llega: devuelve el estado del checkout con su monto y moneda, y
   solo `completed` acredita. Las rutas de retorno `pedido.pago.retorno` y
   `pedido.pago.cancelado` (T04) lo usan al volver del checkout: informan el
   estado real y nunca acreditan desde el navegador. El sandbox no
   devuelve `checkout_url` ni envía webhooks, así que el cobro real se homologa
   en producción con Bs 0,10 o Bs 1. G9 sigue **condicional** hasta la cotización
   escrita y el alta/contrato. Stripe no habilita cuentas de comercio en Bolivia.
2. **Comprobante de transferencia (plan B)**: el comprador ya puede subir JPG,
   PNG o PDF de hasta 5 MB desde `/pedido/{venta}/comprobante/{token}` (T06 y
   T42). El archivo vive en el disco privado y el panel lo descarga con permiso
   `ver ventas`; queda `Pendiente` hasta que la conciliación lo apruebe (T07).
3. **SIN (CUCU / Libélula)**: firma digital, CUFD, envío y código de recepción;
   el esquema ya tiene las columnas (`cufd`, `respuesta_sin`, `codigo_recepcion`).
4. **PDF fiscal**: hoy el detalle muestra el XML; el PDF con formato legal lo
   emite el proveedor.
5. **WhatsApp saliente**: requiere cuenta Business y plantillas aprobadas; hoy la
   cotización se comparte con un enlace `wa.me` y el aviso del pedido va por correo.

Cerrado después de este corte: **filtros EAV** (`atributos[id]=valor`) y búsqueda
`pg_trgm` + `unaccent` del catálogo (`CatalogoFiltrosTest`).
