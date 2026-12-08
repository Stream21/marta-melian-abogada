# Costes de infraestructura y mensajería

Estimación de coste mensual para el despliegue en producción de **Bufete Melián** (`bufete-app-marta`).

**Fecha de referencia:** diciembre 2026  
**Moneda:** euros (€); Hetzner cotizado en USD y convertido (~$1 ≈ €0,92)  
**IVA:** no incluido en las cifras principales; se indica aparte donde aplica

---

## Resumen para la clienta

Versión breve (solo fijos/variables): [`COSTES_RESUMEN_CLIENTA.md`](COSTES_RESUMEN_CLIENTA.md).

Escenario de referencia: **~20 servicios/mes a €400** y **~1.000 WhatsApp/mes**.

| Concepto | €/mes aprox. |
|----------|-------------:|
| Servidor (Hetzner: VPS + backups) | ~23 (~$25) |
| Dominio + número Twilio | ~3 |
| WhatsApp (1.000 avisos, categoría *utility*) | ~22 |
| SMS OTP firma (100 = 20 servicios × 5 OTP) | ~8 |
| Correo transaccional de la app (Brevo free) | 0 |
| **Coste operativo app (infra + mensajería)** | **~56** |
| **Con IVA 21 %** | **~68** |

| Negocio (mismo mes) | Importe |
|---------------------|--------:|
| Ingresos brutos (20 × €400) | **€8.000** |
| Comisión Stripe (~1,5 % + €0,25 × 20) | **~€125** |
| Neto tras Stripe (antes de otros gastos del bufete) | **~€7.875** |
| Coste operativo app | **~€56** |
| **Queda tras Stripe + app** | **~€7.819** |

**Lectura rápida:** Stripe se lleva ~**1,6 %** de la facturación del mes (~€125). La app (servidor + WhatsApp + OTP + correo) ronda **€50–70/mes**. El “margen” frente a ingresos es muy alto; lo que más “pierde” el bufete en este canal es la **comisión de tarjeta**, no el hosting.

**Riesgo WhatsApp:** si Meta reclasifica plantillas como *marketing*, WhatsApp podría subir a **~€50–60/mes** y el total operativo a **~€85–95/mes**.

---

## Alcance

Este documento cubre:

- Servidor VPS y almacenamiento / backups
- Base de datos (PostgreSQL en el mismo VPS)
- Correo electrónico **transaccional de la aplicación**
- SMS (OTP de firma de documentos vía Twilio)
- WhatsApp (notificaciones al cliente vía Twilio)
- Comisiones Stripe sobre el volumen de cobros del escenario

**Queda fuera del total operativo de la app:**

| Concepto | Motivo |
|----------|--------|
| **Holded** | Suscripción del bufete (software de facturación); la API está incluida en el plan |
| **Gmail / Google Workspace** | Buzón humano del despacho; no sustituye el correo transaccional de la app (ver abajo) |
| **Honorarios / nómina / local** | Fuera del alcance técnico |

---

## Correo: Gmail corporativo vs correo de la app

La clienta tiene **Gmail corporativo** (Google Workspace). Eso es correcto para el día a día del despacho (bandeja de entrada, respuesta a clientes).

**No se recomienda** usar esa cuenta Gmail como servidor de correo de la aplicación (altas de expediente, enlaces de pago, OTP por email si hubiera, etc.):

| Opción | Uso | Coste | Recomendación |
|--------|-----|------:|---------------|
| **Google Workspace (Gmail)** | Correo humano del bufete | Suscripción Google (aparte) | Sí, para el equipo |
| **Brevo (plan gratuito)** | Symfony Mailer: avisos automáticos | **€0** hasta ~9.000 emails/mes | **Recomendado** a este volumen |
| **Amazon SES** | Idem, muy barato a escala | ~€0,10 / 1.000 emails | Alternativa si se supera Brevo free |
| **Enviar desde Gmail vía SMTP** | Posible en teoría | €0 de “mailer”, pero frágil | **No recomendado** (límites, spam, SPF/DKIM, bloqueos) |

**Conclusión:** mantener Gmail para personas; **Brevo free** (o SES) para la app → **€0/mes** en el escenario actual (~cientos–1.000 emails/mes).

---

## Servicios utilizados por la aplicación

| Servicio | Uso en el proyecto |
|----------|-------------------|
| **VPS (Hetzner)** | Docker: PHP-FPM, Nginx, PostgreSQL 16, Mercure, frontend React; incluye backups en la factura de referencia |
| **PostgreSQL** | BD principal en el mismo VPS |
| **Correo (Brevo / SES)** | Altas, enlaces de pago, contratación, avisos internos |
| **SMS** | Solo OTP de firma de documentos (`FirmaOtpService`) |
| **WhatsApp** | Altas, reenvío de enlace, enlaces de pago Stripe |
| **Holded** | Facturación / sync (suscripción aparte) |
| **Stripe** | Cobro al cliente final (comisión por transacción) |

---

## Supuestos de la estimación

| Parámetro | Valor |
|-----------|-------|
| Volumen de negocio | 20 servicios/mes × €400 = €8.000 brutos |
| Hetzner | ~**$25/mes** (VPS + backups / servicios asociados) ≈ **€23** |
| Base de datos | PostgreSQL en el mismo VPS |
| Correos app/mes | ~500–1.000 (Brevo free) |
| WhatsApp/mes | **1.000** |
| SMS OTP/mes | **100** (20 servicios × **5 OTP**, estimación conservadora / “a lo bestia”) |
| Proveedor correo app | **Brevo free** (recomendado); SES como alternativa |
| Proveedor SMS/WhatsApp | Twilio |

---

## Costes fijos de infraestructura

| Concepto | €/mes | Notas |
|----------|------:|-------|
| Hetzner (VPS + backups) | 23 | ~$25; tipo de cambio orientativo |
| Dominio (prorrateado) | 1 | ~€10–15/año |
| Número Twilio (SMS) | 2 | Remitente para OTP |
| Base de datos (PostgreSQL en VPS) | 0 | Incluida en el servidor |
| Correo app (Brevo free) | 0 | Ver sección correo |
| **Subtotal fijo** | **~26** | |

---

## Costes variables de mensajería

| Concepto | Volumen/mes | Precio unitario* | €/mes |
|----------|-------------|------------------|------:|
| Correo (Brevo free / SES) | ~500–1.000 | ~€0 | **0** |
| WhatsApp (Twilio + Meta, *utility*) | 1.000 | ~€0,022 | **~22** |
| SMS OTP (Twilio España) | 100 | ~€0,08 | **~8** |
| **Subtotal variable** | | | **~30** |

\* **WhatsApp:** plantillas *utility* (avisos transaccionales). Si Meta las reclasifica como *marketing* (~€0,05–0,06 en España), WhatsApp ≈ **€50–60/mes**.

\* **SMS:** ~$0,0875/SMS ≈ €0,08. Solo OTP de firma. 5 OTP/servicio es techo conservador; en uso real puede ser menor.

\* **Correo:** por debajo del free de Brevo (~300 emails/día), coste **€0**.

---

## Resumen total operativo (app)

| | €/mes | €/año |
|--|------:|------:|
| Costes fijos | ~26 | ~312 |
| Costes variables (mensajería) | ~30 | ~360 |
| **Total sin IVA** | **~56** | **~670** |
| **Total con IVA 21 %** | **~68** | **~810** |
| Techo si WA = marketing | **~85–95** | — |

---

## Margen con Stripe (escenario 20 × €400)

Los cobros al cliente final van por Stripe. No hay cuota fija; sí comisión por cobro exitoso.

| Concepto | Cálculo | Importe |
|----------|---------|--------:|
| Ingresos brutos | 20 × €400 | **8.000** |
| Comisión Stripe | ~1,5 % de 8.000 + €0,25 × 20 | **~125** |
| % “perdido” en Stripe | 125 / 8.000 | **~1,6 %** |
| Neto cobrado (tras Stripe) | 8.000 − 125 | **~7.875** |
| − Coste operativo app | | **−56** |
| **Aprox. disponible tras Stripe + app** | | **~7.819** |

| Ejemplo unitario | Importe |
|------------------|--------:|
| Precio servicio | 400,00 |
| Comisión Stripe (~1,5 % + 0,25) | ~6,25 |
| Neto por servicio (antes de app) | ~393,75 |
| Coste app prorrateado (~56 / 20) | ~2,80 |
| **Neto orientativo por servicio** | **~390,95** |

El coste real de Stripe depende de tarjeta (UE vs no UE), divisa y disputas. Cifras orientativas sin IVA de comisión donde aplique.

---

## Costes al margen (no en el total operativo)

### Holded (suscripción del bufete)

La sync con la API no tiene coste extra de la app; se paga la suscripción de facturación.

| Plan | Facturación anual (promo) | Facturación mensual |
|------|--------------------------|---------------------|
| Plus (autónomo, 250 facturas/año) | ~€7,50/mes | ~€15/mes |
| Básico (hasta 1.000 facturas/año) | ~€14,50/mes | ~€29/mes |
| Estándar (hasta 3.000 facturas/año) | ~€29,50/mes | ~€59/mes |
| Avanzado (hasta 10.000 facturas/año) | ~€49,50/mes | ~€99/mes |

Precios orientativos sin IVA.

### Google Workspace

Suscripción del buzón corporativo: **aparte** del coste de la app. No sustituye Brevo/SES para envíos automáticos.

---

## Desglose por proveedor

| Proveedor | Servicio | €/mes aprox. |
|-----------|----------|-------------:|
| Hetzner | VPS + backups (~$25) | ~23 |
| Dominio | DNS | ~1 |
| Twilio | SMS OTP + WhatsApp + número | ~32 |
| Brevo / SES | Correo transaccional app | 0 |
| **Total infra + mensajería** | | **~56** |
| Stripe (comisión, no cuota) | 20 cobros × €400 | **~125** |

---

## Notas y riesgos

1. **Precios variables:** Twilio, Meta y cloud pueden cambiar tarifas.
2. **WhatsApp:** plantillas aprobadas por Meta; la categoría (*utility* vs *marketing*) mueve el coste.
3. **SMS:** canal caro; limitado a OTP. 5 OTP/servicio es techo “a lo bestia”.
4. **Correo:** Gmail corporativo ≠ mailer de la app. Brevo free basta a este volumen; si se supera ~9.000 emails/mes → plan de pago (~€9) o SES.
5. **Tipo de cambio:** Hetzner en USD; €23 es aproximación de $25.
6. **Este documento no incluye** desarrollo, mantenimiento ni soporte del software.

---

## Referencias

- Configuración Docker: `docker-compose.yml`
- Variables de entorno: `.env.example`, `docs/guides/ENV_DESARROLLO.md`
- Integraciones: Holded, Stripe, Twilio, Symfony Mailer (Brevo/SES)
- Techo resumido: `docs/TRD.md`, `docs/DEPLOYMENT.md`
