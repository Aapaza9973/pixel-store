# 20 — Plantilla de decisiones de D1

**Uso**: una fila por decisión, firmada al cierre de D1 (18:00).
**Vigencia**: Sprint 3 · **Base**: `docs/18-plan-sprint-3.md` §5
**Sin cambios de código**: esta plantilla solo registra decisiones.

---

## 1. Tablero de cierre

| # | Decisión | Opciones | Criterio de cierre (verificable) | Responsable | Fecha límite | Estado |
|:-:|---|---|---|---|---|---|
| D1-1 | **G9 · Medio de cobro** | QR Simple · PagosYa · Libélula · transferencia | Cotización escrita con comisión, alta y abono + sandbox o contrato; plan B declarado si no hay proveedor | Jose | D1 · 18:00 | 🟡 sandbox ✅ · falta cotización |
| D1-2 | **Tarifas de envío** | Fija · por zona · gratis desde monto | Tabla de valores y zonas aprobada; retiro en tienda = Bs 0; umbral de envío gratis definido | Alvaro | D1 · 18:00 | ☐ |
| D1-3 | **Destinatario interno** | Correo del dueño · operaciones · ambos | Buzón real que alguien lee, con copia al dueño; remitente y SPF/DKIM definidos | Brandon | D1 · 18:00 | ☐ |
| D1-4 | **Analítica y consentimiento** | GA4 · Plausible · Umami · ninguna | Herramienta elegida, banner aceptado/rechazado, texto de privacidad y retención | Franco | D1 · 18:00 | ☐ |
| D1-5 | **Fiscal / legal** | Factura SIN simulada · postergar salida | Acta: se sale con factura marcada como simulada **o** se posterga G16 hasta tener proveedor | Einar | D1 · 18:00 (acta en G16) | ☐ |

> La sexta decisión del plan (permiso de cancelación para el Vendedor) se cierra
> con T48 en D4 y se registra en la matriz de `docs/04-roles-permisos.md`; no
> bloquea D1.

---

## 2. Fichas de decisión

### D1-1 · G9 — Medio de cobro

- **Pregunta**: ¿con qué medio cobra la tienda los pedidos web?
- **Insumo**: `docs/19-decision-cobro-sprint-3.md` (comisión, alta, abono, requisitos).
- **Decisión**: ______________________________________________________
- **Plan B declarado**: transferencia + comprobante (HU-S3-02) · ☐ sí ☐ no
- **`PAGOS_MODO` resultante**: ☐ `produccion` ☐ `simulado`
- **Evidencia adjunta**: ☐ cotización escrita ☐ alta/contrato ☑ sandbox (2026-12-01) ☑ firma del webhook
- **Responsable**: Jose · **Aprueba**: dueño · **Fecha**: ____/____/2026 · ____:____
- **Si no se cierra**: HU-S3-01 queda fuera y se arranca T42/T11 en D2.

### D1-2 · Tarifas de envío

- **Pregunta**: ¿cuánto cuesta enviar y desde qué monto es gratis?
- **Decisión**: ______________________________________________________
- **Valores**: retiro Bs ____ · delivery Bs ____ · gratis desde Bs ____
- **Zonas** (si aplica): ____________________________________________
- **Evidencia adjunta**: ☐ tabla firmada ☐ costo real del mensajero ☐ política publicada
- **Responsable**: Alvaro · **Aprueba**: dueño · **Fecha**: ____/____/2026 · ____:____
- **Si no se cierra**: T45 bloquea el checkout con delivery y G14 no pasa.

### D1-3 · Destinatario interno

- **Pregunta**: ¿a qué buzón llega el aviso de pedido nuevo y quién lo atiende?
- **Decisión**: ______________________________________________________
- **Buzón**: ______________________ · **Copia**: ______________________
- **Remitente**: ______________________ · **Dominio verificado**: ☐ SPF ☐ DKIM ☐ DMARC
- **Evidencia adjunta**: ☐ correo de prueba recibido ☐ responsable de respuesta definido
- **Responsable**: Brandon · **Aprueba**: dueño · **Fecha**: ____/____/2026 · ____:____
- **Si no se cierra**: T43 usa un correo hardcodeado y los pedidos se pierden.

### D1-4 · Analítica y consentimiento

- **Pregunta**: ¿qué se mide, con qué herramienta y con qué consentimiento?
- **Decisión**: ______________________________________________________
- **Herramienta**: ______________________ · **Cookies**: ☐ sí ☐ no
- **Datos personales recolectados**: ________________________________
- **Retención**: ______ meses · **Texto de privacidad**: ☐ publicado
- **Evidencia adjunta**: ☐ cuenta creada ☐ banner probado ☐ política enlazada en el footer
- **Responsable**: Franco · **Aprueba**: dueño · **Fecha**: ____/____/2026 · ____:____
- **Si no se cierra**: G15 mide sin base legal o no mide; el `purchase` queda sin dueño.

### D1-5 · Decisión fiscal / legal

- **Pregunta**: ¿se sale a producción con factura SIN simulada o se posterga?
- **Decisión**: ______________________________________________________
- **Alcance**: ☐ factura simulada, marcada como no válida ☐ se posterga G16
- **Documentos**: ☐ términos ☐ privacidad ☐ devoluciones ☐ aviso de factura simulada
- **Evidencia adjunta**: ☐ acta firmada ☐ pantalla que advierte la simulación
- **Responsable**: Einar · **Aprueba**: dueño · **Fecha**: ____/____/2026 · ____:____
- **Si no se cierra**: G16 no se firma y no se publica; no se recorta el alcance.

---

## 3. Reglas de la reunión

1. **Quórum**: dueño + los cinco responsables. Sin el dueño no hay decisión, solo recomendación.
2. **Una decisión, una firma**: no se cierra por consenso verbal ni por chat.
3. **Cut-off único**: D1 18:00. Lo que no se firme, cae al default declarado en cada ficha.
4. **Sin reapertura**: una decisión firmada solo cambia con una nota nueva fechada y firmada.
5. **Evidencia primero**: si falta el adjunto, la decisión queda “condicional”, no “cerrada”.
6. **Registro**: este archivo se copia a `Doc requerimientos/Decisiones D1.md` el mismo día y se enlaza desde `docs/18`.

---

## 4. Calendario de referencia

Si D1 es **lunes 30/11/2026**:

| Día | Fecha | Hito |
|:-:|---|---|
| D1 | lun 30/11 | Cierre de las cinco decisiones · cut-off G9 18:00 |
| D2 | mar 01/12 | G10 · cobro y webhook |
| D3 | mié 02/12 | T42 comprobante |
| D4 | jue 03/12 | G11 · G13 · T48 |
| D5 | vie 04/12 | G12 · G14 · G15 |
| D6 | sáb 05/12 | T49 · ensayo de salida |
| D7 | dom 06/12 | G16 · salida o postergación |

Si D1 cambia, se desplaza la tabla completa; las horas relativas no cambian.

> **Corte real al 2026-12-07**: 42 de 49 tareas cerradas y 89 de 108 h. La tabla
> anterior es un calendario de referencia (D1 = lunes 30/11), no un registro de
> avance: G9 sigue condicional por T01 y G16 no se firmó porque depende de T40.
> Estado actual en `docs/18-plan-sprint-3.md` §0.

---

## 5. Firma

| Decisión | Decidido por | Fecha | Versión |
|---|---|---|---|
| D1-1 | | | |
| D1-2 | | | |
| D1-3 | | | |
| D1-4 | | | |
| D1-5 | | | |

**Trazabilidad**: `docs/18-plan-sprint-3.md` §5; `docs/19-decision-cobro-sprint-3.md`;
`Doc requerimientos/Cronograma Sprint 3.xlsx`, hoja 1 (G9–G16).
