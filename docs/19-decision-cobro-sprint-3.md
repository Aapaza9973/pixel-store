# 19 — Decisión de cobro del Sprint 3 (G9)

**Estado**: borrador para firma · **Gate**: G9 · **Cut-off**: cierre de D1, 18:00
**Responsable**: Jose · **Aprueba**: dueño del negocio
**Fecha de investigación**: 2026-11-26 · **Sin cambios de código**
**Revisado**: 2026-12-07 · El Sprint 3 va **42 de 49 tareas cerradas y 89 de
108 h**; G9 sigue **condicional** y **T01** (cotización escrita y contrato) es su
única dependencia pendiente.

---

## 1. Qué decide este documento

Qué medio de cobro usa la tienda para los pedidos web del Sprint 3, con
**comisión, plazo de alta, plazo de abono y requisitos** verificables. La
decisión habilita o descarta HU-S3-01 (pago en línea) y fija el valor de
`PAGOS_MODO`.

No implementa nada: no hay migraciones, rutas, credenciales ni cambios de
`.env`. Solo decide y deja la evidencia que G9 exige.

**Regla del gate**: si al cierre de D1 no hay proveedor con cuenta habilitada,
comisión y comprobante documentados por escrito, se activa el plan B
(transferencia + comprobante, HU-S3-02) y HU-S3-01 no se codifica.

---

## 2. Restricciones que mandan

| Restricción | Consecuencia |
|---|---|
| La tienda vende **bienes físicos** con envío (HU-S3-05) | Descarta los merchant of record: Paddle y Lemon Squeezy prohíben productos físicos |
| Stripe **no abre cuentas** a empresas bolivianas | No se puede “resolver con Stripe” ni con un link de pago tipo Stripe |
| El checkout es propio (Laravel) y el pedido reserva stock al crearse | Se necesita confirmación por webhook o aprobación manual; un link externo rompe el flujo |
| Volumen bajo y ticket medio en bolivianos | Una comisión variable pesa más que una mensualidad fija solo por encima de cierto volumen |
| Facturación SIN todavía simulada | El cobro no puede prometer factura válida; eso es G16/T49 |

---

## 3. Opciones evaluadas

### A. QR Simple estático (app del banco / Red Enlace)

- **Comisión**: 0 % para comercio y cliente.
- **Alta**: la entrega el banco al afiliar la cuenta; no hay plazo publicado, depende de cada entidad.
- **Abono**: inmediato en la cuenta del comercio.
- **Requisitos**: cuenta bancaria y afiliación; para cuenta empresarial, NIT y documentación del titular.
- **Integración**: ninguna. El comprador escanea, paga y sube el comprobante; el panel aprueba (T42/T11).
- **Riesgo**: validación manual, comprobantes falsos o duplicados, y nadie concilia si el equipo se descuida.
- **Encaje**: es el plan B “mejorado”. No habilita HU-S3-01, pero deja la tienda cobrando el día 1.

### B. PagosYa Checkout Web (QR dinámico + API)

- **Comisión**: 0 % por venta QR; plan fijo **desde Bs 249/mes**.
- **Límite del plan**: hasta **Bs 150.000** de ventas mensuales.
- **Alta**: sandbox disponible; la cuenta se valida antes de pasar a producción (plazo no publicado, confirmar por escrito).
- **Abono**: directo a la cuenta bancaria, sin intermediario.
- **Requisitos**: cuenta en una entidad aliada (Banco Económico, BNB, Red Enlace); **no exige NIT** para persona natural.
- **Integración**: API, webhooks, dashboard y sandbox; encaja con T03/T04/T44.
- **Riesgo**: proveedor joven; hay que confirmar permanencia, SLA y qué pasa si cambia el plan.
- **Encaje**: es la única opción con comisión 0 % **y** confirmación automática.

### C. Libélula (pasarela multicanal)

- **Comisión**: **2,5 %** por pago recibido; sin costo de afiliación ni mensualidad.
- **Alta**: **24 h** desde que se entrega la documentación completa.
- **Abono**: 24–48 h según la fuente del proveedor.
- **Requisitos** (persona jurídica): escritura de constitución, poder del representante, CI, registro de comercio, **NIT**, cuenta bancaria, formulario ATC y contrato firmado. Unipersonal: CI, registro de comercio, NIT y cuenta.
- **Integración**: API REST, plugins y checkout alojado; acepta tarjetas, QR Simple y Tigo Money.
- **Riesgo**: 2,5 % sobre todo lo cobrado, incluidas ventas de bajo margen.
- **Encaje**: la opción madura si el negocio tiene NIT y quiere tarjetas además de QR.

### D. PagosNet

- **Comisión**: **3 %–3,5 %** en tarjetas, según volumen.
- **Alta**: proceso de habilitación largo; conviene iniciarlo con semanas de anticipación.
- **Abono**: variable según banco asociado.
- **Requisitos**: empresa constituida con NIT; costo de integración de API alrededor de **Bs 1.800** por única vez.
- **Integración**: API y conectores para WooCommerce, Magento, PrestaShop y Odoo; también puntos de recaudación en efectivo.
- **Encaje**: descartable para este sprint por plazo de alta y costo fijo de integración.

### E. Transferencia bancaria + comprobante (plan B)

- **Comisión**: 0 % de pasarela; solo la comisión bancaria normal de la transferencia.
- **Alta**: inmediata; solo hay que publicar los datos de la cuenta.
- **Abono**: mismo día o siguiente, según banco y horario.
- **Requisitos**: cuenta a nombre del negocio y una persona que revise la bandeja.
- **Integración**: T42 (subida por token) + T11 (aprobar/rechazar) + T43 (correos).
- **Riesgo**: 5–15 minutos por pedido entre revisar, conciliar y responder; comprobante adulterado; pedido pagado y expirado a la vez.
- **Encaje**: es el default si G9 no se cierra. La industria lo considera manejable hasta ~80 pedidos/mes con una sola persona controlando los cobros.

### F. Merchant of record (Paddle, Lemon Squeezy, Gumroad)

- **Comisión**: Paddle ~5 % + USD 0,50; Gumroad **10 % + USD 0,50** más procesamiento; Lemon Squeezy está **cerrado a nuevos vendedores**.
- **Pago al vendedor**: Paddle paga **una vez al mes** (corte el día 1, envío antes del 15, mínimo USD 100, por transferencia o Payoneer); Gumroad permite depósito en bolivianos con mínimo **Bs 200**.
- **Requisitos**: alta como vendedor; Bolivia figura entre los países aceptados por Paddle, Lemon Squeezy y Gumroad.
- **Problema decisivo**: **Paddle y Lemon Squeezy prohíben productos físicos**. Gumroad los admite con matices, pero su checkout reemplaza el carrito, el envío y la facturación propios.
- **Encaje**: no sirve para esta tienda. Queda documentado para no volver a evaluarlo.

### G. Descartadas

- **Stripe**: no opera con empresas constituidas en Bolivia.
- **Cripto/USDT**: sin respaldo contable ni factura; agrega riesgo cambiario y de cumplimiento sin resolver nada.

---

## 4. Comparación

| Opción | Comisión | Costo fijo | Alta | Abono | ¿Confirma sola? | ¿Sirve aquí? |
|---|---|---:|---|---|---|---|
| A. QR Simple estático | 0 % | 0 | Días, según banco | Inmediato | No | **Sí, plan B** |
| B. PagosYa | 0 % | Bs 249/mes | Sandbox **aprobado 2026-12-01**; producción a validar | Directo a cuenta | **Sí (webhook)** | **Sí, si el volumen lo justifica** |
| C. Libélula | 2,5 % | 0 | 24 h con docs | 24–48 h | Sí | **Sí, si hay NIT** |
| D. PagosNet | 3–3,5 % | Bs 1.800 una vez | Semanas | Variable | Sí | No en este sprint |
| E. Transferencia + comprobante | 0 % | 0 | Inmediata | Mismo día | No (manual) | **Sí, fallback** |
| F. Merchant of record | 5–10 % | 0 | Días/semanas | Mensual | Sí | **No: prohíbe físicos** |

### El número que decide entre B y C

El punto de equilibrio es **Bs 249 ÷ 2,5 % = Bs 9.960 de venta web al mes**.

- Por debajo de ~Bs 10.000/mes, Libélula cuesta menos (comisión variable, sin fijo).
- Por encima, PagosYa cuesta menos (0 % y mensualidad fija).
- Con ticket medio de Bs 500, el cruce está en **~20 pedidos web al mes**.

---

## 5. Regla de decisión en tres preguntas

1. **¿Hay NIT y cuenta empresarial?**
   No → QR Simple + comprobante (A+E) o PagosYa (B, admite persona natural).
2. **¿La venta web estimada supera Bs 10.000/mes?**
   No → Libélula (C). Sí → PagosYa (B).
3. **¿Hacen falta tarjetas, no solo QR?**
   Sí → Libélula (C). Solo QR → A, B o E.

---

## 6. Decisión propuesta (a firmar)

| Campo | Valor |
|---|---|
| Proveedor elegido | ☐ A · QR Simple + comprobante  ☐ B · PagosYa  ☐ C · Libélula  ☐ E · Transferencia |
| Modalidad | ☐ QR dinámico con webhook  ☐ QR estático + aprobación manual  ☐ Transferencia + aprobación manual |
| Comisión aceptada | ______ % + Bs ______ fijo/mes |
| Alta estimada | ______ días hábiles |
| Abono estimado | ______ |
| Requisitos entregados | ☐ NIT  ☐ Registro de comercio  ☐ CI del representante  ☐ Cuenta bancaria  ☐ Contrato |
| `PAGOS_MODO` resultante | ☐ `produccion`  ☐ `simulado` |
| Plan B si falla la integración | Transferencia + comprobante (HU-S3-02) |
| Decide | ______________________ |
| Fecha y hora | ____/____/2026 · ____:____ |

**Recomendación por defecto**: si el negocio tiene NIT y no quiere costo fijo,
**Libélula**; si no tiene NIT o la venta web supera Bs 10.000/mes, **PagosYa**;
si ninguna se habilita antes del cut-off, **QR Simple + comprobante**. En los
tres casos la tienda cobra el día 1; lo que cambia es cuánta conciliación manual
absorbe el equipo.

---

## 7. Evidencia que cierra G9

Adjuntar al acta, sin excepción:

- [ ] Cotización **por escrito** del proveedor con comisión, costo fijo y plazo de abono (un precio de blog no cierra un gate).
- [ ] Confirmación de alta o número de contrato, con fecha.
- [x] Credenciales de **sandbox** o instructivo de integración. → aprobado el 2026-12-01; la clave vive en `.env`.
- [x] Documentación de **firma del webhook** y formato del evento. → `X-PagosYa-Signature`, HMAC-SHA256 hexadecimal del cuerpo crudo.

**Estado al 2026-12-01**: sandbox ✅, firma del webhook ✅. Faltan la cotización
por escrito y el alta/contrato → G9 queda **condicional**, no cerrado.

**Estado al 2026-12-06**: el sandbox sigue aprobado y la firma del webhook ya está
implementada en el código (T02–T04, T44); siguen faltando la cotización escrita y
el alta/contrato. G9 sigue **condicional** y T01 es, junto con T40 (G16), una de
las dos únicas tareas del sprint pendientes por dependencia externa.

**Estado al 2026-12-08**: la clave sandbox sigue vigente (crea checkouts con
`201`), pero `get-checkout-status` responde `401` a toda petición, incluida la de
un `checkout_id` recién emitido por el sandbox y la que va sin credenciales. La
consulta de estado queda sin homologar hasta que el proveedor aclare cómo se
autentica; reproducción y preguntas en **§7.2**.
- [ ] Datos de la cuenta de abono y titular.
- [ ] Contacto de soporte y horario de atención.
- [ ] Fecha de la primera prueba de cobro real de bajo monto.

Si falta cualquiera de los tres primeros puntos, G9 **no se considera cerrado**
aunque el proveedor haya respondido por WhatsApp.

### 7.1 · Contrato técnico de PagosYa (leído el 2026-12-01)

| Dato | Valor |
|---|---|
| Autenticación | `Authorization: Bearer <API key>`; pruebas `sk_test_…`, producción `pk_live_…` |
| Checkout (producción) | `POST https://nbjwpakpimrqfocsxkda.supabase.co/functions/v1/create-external-checkout` |
| Checkout (sandbox) | `POST …/functions/v1/sandbox-create-checkout` — solo acepta `sk_test_…` |
| Cuerpo | `amount`, `currency` (BOB), `order_id` (≤120, `[A-Za-z0-9._-]`), `success_url`, `cancel_url`, `metadata`, `expiration_minutes` |
| Respuesta útil | `checkout_id`, `checkout_url`, `status_url`, `status`, `expires_at`, `qr.data_url`, `qr.branded` |
| Estados | `pending` · `processing` · `completed` · `expired` · `failed` · `cancelled`; solo `completed` acredita |
| Webhook | `checkout.completed`, firma `X-PagosYa-Signature`; el secreto es **distinto** de la API key |
| Límite | 60 req/min por clave; `429` con `Retry-After` |
| Vigencia | Producción: máximo 5 min (`expires_at` manda). Sandbox: 5–1.440 min |
| Errores | `400` inválido · `401` clave · `402` comisión vencida · `409` `DUPLICATE_ORDER_ID` · `413` payload · `429` límite · `503` facturación |

**Límites del sandbox que afectan al cronograma:**

- El QR es ficticio y **no pagable**; no hay dinero ni comisión real.
- **No devuelve `checkout_url` ni `status_url`**: la consulta de estado no se
  puede probar ahí. Se homologa en producción con Bs 0,10 o Bs 1.
  Implementada el 2026-12-05 en `PagosYaService::consultarEstado()` según el
  contrato de la doc del proveedor: `GET …/get-checkout-status?checkout_id=<uuid>`
  con `Authorization: Bearer <API key>` (el `checkout_id` va como query param,
  no en el cuerpo). El identificador se guarda en `pagos.referencia` al crear el
  checkout; el retorno lo lee de ahí para consultar.
- **No envía webhooks**: T44 se valida con tests locales que firmen el cuerpo
  con el secreto, y el callback real se confirma en la prueba de bajo monto.
- Reusar un `order_id` devuelve **409 `DUPLICATE_ORDER_ID`**: los tests deben
  generar referencias únicas por corrida.

### 7.2 · Prueba del sandbox al 2026-12-08: la consulta de estado responde `401`

Sonda directa a las URLs de `config/pagos.php`, sin pasar por la aplicación:

| Prueba | Resultado |
|---|---|
| `POST …/sandbox-create-checkout` con la clave de `.env` | **201** `environment: "sandbox"`, `livemode: false`, `status: "pending"`, con `checkout_id`, `qr_code: PAGOSYA-SANDBOX:…:NON_PAYABLE` y `warning`. No incluye `checkout_url` ni `status_url`, como ya estaba documentado |
| El mismo `POST` con una clave inventada | **401** `{"error":"Invalid sandbox API key"}` |
| `GET …/get-checkout-status?checkout_id=<uuid recién creado>` con `Authorization: Bearer <clave válida>` | **401** `{"error":"Unauthorized"}` |
| El mismo `GET` con cabecera `apikey`, con `apikey` + `Bearer`, y **sin cabecera** | **401** `Unauthorized` en los tres casos |
| `GET` con un `checkout_id` que no es UUID | **400** `Invalid checkout_id` (valida el id antes de autenticar) |

`checkout_id` de prueba emitido por el sandbox: `234a0fa5-c114-4c80-83f6-6dbe1d3375a1`
(`order_id` `probe-20261208081644-7082-real-777`, Bs 1, QR no pagable).

**Lectura:** la clave sandbox **sigue vigente** —con ella se crea el checkout—,
pero `get-checkout-status` rechaza toda petición: tanto la del `checkout_id` que
el propio sandbox acaba de emitir como la que no lleva credenciales. No es un
problema de `.env`, del formato del `checkout_id` ni de nuestra red: el endpoint
no acepta el esquema `Authorization: Bearer <API key>` que documenta el contrato
de §7.1.

**Consecuencia:** `PagosYaService::consultarEstado()` no se puede homologar en
sandbox. Si se la llama hoy contra el sandbox, cae en la rama `401` de
`mensajeEstadoFallido()` («La pasarela rechazó nuestras credenciales»). Por eso
**T02–T04 siguen «En progreso»**: es una dependencia del proveedor, no del
código. El cobro por webhook firmado no se ve afectado por esto.

**Qué hay que preguntarle a PagosYa** (por escrito, para adjuntar a G9 y G16):

1. Con qué credencial se llama a `get-checkout-status`: ¿la API key va en
   `Authorization: Bearer <API key>`, en la cabecera `apikey`, o el endpoint
   exige un token de sesión/JWT del panel?
2. Si esa credencial es distinta de la `sk_test_…`, cómo se emite y si la misma
   sirve en producción (el contrato dice «mismo endpoint para sandbox y
   producción»).
3. Si el endpoint está habilitado en el proyecto sandbox
   `nbjwpakpimrqfocsxkda` o si requiere que ellos activen algo (verificación de
   JWT, plan, permiso de la clave).
4. Si el `status_url` de la respuesta del checkout —cuando exista— es la forma
   prevista de consultar el estado y con qué autenticación se abre.
5. Confirmación por escrito de que la clave `sk_test_…` en uso sigue vigente y
   hasta cuándo, y de la fecha de la prueba de cobro real de bajo monto.

---

## 8. Consecuencias y puntos abiertos

- **Reembolsos**: ningún medio resuelve la devolución sola. Con QR y
  transferencia el reembolso es manual y debe registrarse para que el cierre de
  caja no descuadre; hoy no existe flujo.
- **Contracargos**: QR y transferencia no tienen contracargo; el riesgo se
  traslada a comprobantes falsos y a la aprobación manual.
- **Facturación**: el cobro no habilita factura fiscal. La venta web real sin
  SIN válido sigue siendo decisión de G16/T49.
- **Comentario obsoleto (resuelto en T02, 2026-12-01)**: `config/pagos.php` ya
  documenta PagosYa (sandbox/producción) y deja constancia de que Stripe y
  PayPal no habilitan cuentas de comercio en Bolivia.
- **Datos de la investigación**: comisiones y plazos son referenciales, tomados
  de fuentes públicas el 2026-11-26. Solo la cotización escrita obliga.

---

## 9. Fuentes

| Tema | Fuente |
|---|---|
| QR Simple: 0 %, Red Enlace/ASOBAN, validación manual | <https://bemorex.com/blog/pagos-digitales-qr-bolivia-integrar-negocio> · <https://www.redenlace.com.bo/productos-y-servicios/otros-servicios/simple-qr> |
| PagosYa: 0 %, Bs 249/mes, sin NIT, webhooks | <https://www.pagosya.com.bo/checkout-web-pagosya> · <https://www.pagosya.com.bo/guias/pasarelas-de-pago-bolivia> |
| Libélula: 2,5 %, 24 h, requisitos | <https://libelula.bo/soporte-libelula/> · <https://libelula.bo/registro-en-libelula> |
| PagosNet: 3–3,5 %, Bs 1.800, NIT | <https://bemorex.com/blog/ecommerce-en-bolivia-vender-online-pasarelas> |
| Stripe no opera en Bolivia | <https://stripe.com/es/global> |
| Paddle prohíbe bienes físicos y paga mensual | <https://www.paddle.com/help/start/intro-to-paddle/what-am-i-not-allowed-to-sell-on-paddle> · <https://www.paddle.com/help/manage/get-paid/when-and-how-do-i-get-paid> |
| Lemon Squeezy prohíbe físicos y está cerrado a nuevos vendedores | <https://docs.lemonsqueezy.com/help/getting-started/prohibited-products> · <https://founderpayouts.com/guides/lemon-squeezy-alternatives/> |
| Gumroad: 10 % + USD 0,50, mínimo Bs 200 | <https://gumroad.com/pricing> · <https://gumroad.com/help/article/13-getting-paid.html> |
| QR interoperable y redes de adquirencia (BCB) | <https://www.bcb.gob.bo/webdocs/publicacionesbcb/2026/05/24/IVSP%202025vf.pdf> |

---

## 10. Fuera de alcance

- Integrar el proveedor, crear migraciones o tocar `config/pagos.php`.
- Contratar o pagar el plan mensual.
- Resolver facturación SIN, reembolsos o contracargos.
- Cambiar el alcance de HU-S3-01/HU-S3-02: si G9 cae en plan B, HU-S3-01 queda fuera.

**Trazabilidad**: `docs/18-plan-sprint-3.md` §3 (regla de G9) y §5 (decisiones
previas a D1); `Doc requerimientos/Cronograma Sprint 3.xlsx`, hoja 1.
