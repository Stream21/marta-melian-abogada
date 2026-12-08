# PRD — Bufete App

> Producto reutilizable de gestión de expedientes para despachos.  
> Instancia actual: **Bufete Melián** (1 despacho). Multi-despacho = visión, no v1.  
> Detalle técnico → [TRD.md](TRD.md) · Flujos → [APP_FLOW.md](APP_FLOW.md)

## Resumen

Plataforma web que sustituye el seguimiento en Excel/WhatsApp por un ecosistema: captación → contratación (identidad, firmas, pago) → documentación → tramitación → resolución/notificación final, con avisos centralizados y portal del cliente por enlace.

## Problema

Sin la app, el despacho usa hojas de cálculo como recordatorio y canales sueltos (WhatsApp, email, Holded a mano). Eso rompe el engranaje entre captar al cliente, pedir documentos, cobrar, tramitar y avisar del resultado: se pierden plazos, se duplica trabajo y el cliente no tiene un único sitio donde actuar.

## Objetivo (v1)

v1 = **lo ya implementado en código y desplegado en prod** (`https://app.martamelianguerraabogados.com`; BD a limpiar).  
Permitir al despacho operar el ciclo completo de un expediente de **extranjería** (Mercurio) con staff autenticado y cliente por token, integrando cobros (Stripe/manual → Holded factura) y notificaciones (email, WhatsApp, SMS OTP).

## Usuarios

| Actor | Acceso | Qué hace |
|-------|--------|----------|
| Staff (`ROLE_USER` / `ROLE_ADMIN`) | Login JWT email+password | Alta/gestión expedientes, validaciones, tramitación, gastos, facturación, config catálogo, dashboard |
| Cliente final | Solo enlace mágico `/acceso/{token}` — **sin cuenta ni login** | Identidad/OCR, firmas OTP, pago, subir docs, responder requerimientos |
| Sistema externo | Webhooks / APIs | Stripe (pagos), Holded (contactos/facturas/cobros), Twilio (SMS/WhatsApp), Mailer, Mercure (tiempo real) |

No hay roles de secretaría/pasante en v1. `ROLE_ADMIN` vs `ROLE_USER`: existe en código; permisos diferenciales finos = fuera de alcance activo.

## Funcionalidades (v1 — en código)

1. **Auth staff** — login JWT, sesión API.
2. **Clientes** — alta, ficha, deduplicación por documento/teléfono.
3. **Expedientes** — alta, fases `contratacion → documentacion → tramitacion → resolucion`, estados abierto/cancelado/archivado, cancelar/reabrir, canales de aviso.
4. **Contratación (portal + despacho)** — datos/identidad (OCR), firmas (hoja encargo, designación, RGPD) con OTP SMS, pago Stripe o instrucciones; validar/devolver pasos.
5. **Cobro → Holded** — al confirmar cobro: sincronizar contacto, generar/actualizar factura y registrar pago en Holded (entre pago validado y avance a documentación).
6. **Documentación** — checklist activo + carta de plantilla (activar a demanda), subida cliente/abogado, validar/devolver/derivar, avanzar a tramitación cuando el checklist está completo.
7. **Tramitación** — presentación, seguimiento Mercurio, requerimientos (campos/docs/oficios), escritos, avanzar a resolución.
8. **Resolución** — registro outcome / gestión post-resolución (según código actual).
9. **Gastos, agenda, dashboard, búsqueda, facturación global, notas, archivo ZIP.**
10. **Config despacho** — servicios, trámites, plantillas hoja de encargo/escritos, logo/membrete, campos formulario.
11. **Realtime** — Mercure para portal/despacho donde esté cableado.

## Prioridades

| P | Qué | Nota |
|---|-----|------|
| P0 | Ciclo expediente extranjería + portal token + cobro Holded | Núcleo v1 |
| P0 | Avisos email/WhatsApp + OTP firma | Operación diaria |
| P1 | Dashboard, agenda, gastos, facturación vista despacho | Ya en app |
| P1 | Catálogo trámites/servicios configurables | Extranjería primero |
| P2 | Sentry | Elegido; **no implementado** → [PENDIENTE] |
| P2 | Product analytics | Herramienta **no elegida** → [PENDIENTE] |
| P2 | Otros ámbitos jurídicos (no extranjería) | Esperan **visto bueno de la clienta** |

## Fuera de alcance (v1)

- App móvil nativa.
- Firma cualificada eIDAS.
- Gestión activa de trámites **que no son de extranjería** hasta OK de la clienta (visión de producto sí; ejecución no).
- Multi-tenant / varios despachos en una instancia.
- Cuenta/login propio del cliente.
- Roles finos (admin/abogado/secretaría con matrices distintas).
- Contabilidad más allá de Holded + cobros Stripe/manual.

## Métricas de éxito

[PENDIENTE] — no definidas aún. Candidatas a acordar: % altas que cierran contratación sin visita presencial; tiempo medio captación→pago; % docs validados a la primera; incidentes cobro/factura Holded duplicada = 0.

## Riesgos

| Riesgo | Mitigación |
|--------|------------|
| Prod actual con datos de prueba; limpieza BD | Procedimiento en [DEPLOYMENT.md](DEPLOYMENT.md) |
| Dependencia Holded/Stripe/Twilio | Fallos y degradación en [TRD.md](TRD.md) |
| WhatsApp: plantillas Meta / recategorización coste | Techo infra **€90–100/mes**; ver costes en TRD / `docs/guides/COSTES_INFRAESTRUCTURA.md` |
| OCR identidad imperfecto | Flujo de corrección manual en portal + validación abogado |
| Ámbitos no extranjería sin OK clienta | No implementar hasta aprobación explícita |
| Sentry/analytics ausentes | Observabilidad limitada hasta P2 |

## Decisiones de producto ya tomadas

- Un solo despacho por instancia (hoy).
- Cliente sin registro: solo token.
- Conventional Commits en inglés (detalle en [CODE_STYLE.md](CODE_STYLE.md)).
- Entornos: **dev** (local Docker) y **prod** únicamente.
