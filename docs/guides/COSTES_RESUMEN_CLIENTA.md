# Estimación de costes mensuales — Bufete Melián

**Fecha:** diciembre 2026 · Cifras orientativas sin IVA (salvo donde se indica)

Escenario de referencia: **~20 servicios/mes a €400** · **~1.000 WhatsApp/mes** · **~100 SMS OTP** (5 por servicio).

---

## Costes fijos (aprox.)

| Concepto | €/mes |
|----------|------:|
| Servidor + copias de seguridad | ~23 |
| Dominio + número para SMS | ~3 |
| Correo automático de la aplicación | 0 |
| **Total fijo** | **~26** |

---

## Costes variables (aprox.)

| Concepto | Volumen | €/mes |
|----------|---------|------:|
| WhatsApp (avisos a clientes) | 1.000 | ~22 |
| SMS (códigos de firma) | 100 | ~8 |
| **Total variable** | | **~30** |

---

## Total mensual de la aplicación

| | €/mes |
|--|------:|
| Fijos + variables | **~56** |
| Con IVA 21 % | **~68** |

En un mes con ese volumen de negocio (€8.000 brutos), la comisión de cobro con tarjeta (Stripe) es del orden de **~€125**. El coste de la aplicación (~€56) es pequeño frente a eso.

*Detalle técnico y supuestos: `docs/guides/COSTES_INFRAESTRUCTURA.md`.*
