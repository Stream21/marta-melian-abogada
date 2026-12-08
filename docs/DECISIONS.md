# DECISIONS — ADRs

> Nueva decisión → copiar plantilla abajo, incrementar ID, enlazar desde PRD/TRD si cambia alcance.

## Plantilla

```markdown
## ADR-XXX — Título corto

- **Estado:** propuesta | aceptada | reemplazada por ADR-YYY | obsoleta
- **Fecha:** YYYY-MM-DD
- **Contexto:** problema / fuerza que obliga a elegir
- **Decisión:** qué se eligió
- **Alternativas:** opciones descartadas
- **Consecuencias:** trade-offs, qué hay que mantener
```

---

## ADR-001 — Arquitectura hexagonal Symfony + React SPA

- **Estado:** aceptada
- **Fecha:** 2025-02 (aprox. inicio repo)
- **Contexto:** App de despacho con integraciones y ciclo de expediente complejo.
- **Decisión:** Backend hexagonal (`Domain` / `Application` / `Infrastructure`) + frontend React en `frontend/`.
- **Alternativas:** Monolito Twig; BFF separado.
- **Consecuencias:** Controllers delgados; dos stacks que desplegar; docs en TRD/CODE_STYLE.

## ADR-002 — Un despacho por instancia (no multi-tenant)

- **Estado:** aceptada
- **Fecha:** 2026-10-03
- **Contexto:** Producto reutilizable a futuro, pero operación actual = Bufete Melián.
- **Decisión:** Una BD / una instancia por despacho. Multi-tenant fuera de v1.
- **Alternativas:** Schema-per-tenant; fila `despacho_id` en todas las tablas.
- **Consecuencias:** Branding vía `despacho_config`; clonar instancia para otro bufete.

## ADR-003 — Cliente sin cuenta: acceso por token

- **Estado:** aceptada
- **Fecha:** 2026-06 (flujo contratación) / confirmado 2026-10-03
- **Contexto:** Reducir fricción de alta y soporte de passwords de clientes.
- **Decisión:** `access_token` opaco en URL `/acceso/{token}`; sin login cliente.
- **Alternativas:** Cuenta + magic link; OTP login cada visita.
- **Consecuencias:** Token = secreto de capacidad; sin TTL en código (ver SECURITY).

## ADR-004 — Firmas in-app (simple); OTP opcional; sin TSP obligatorio

- **Estado:** aceptada (ampliada 2026-12-08)
- **Fecha:** 2026-06 / 2026-12-08
- **Contexto:** Evidencia remota de aceptación (hoja, designación, RGPD). Marta prioriza UX; OTP SMS percibido como fricción. Pregunta de cumplimiento: ¿hace falta Signaturit?
- **Decisión:** Firma electrónica **simple** in-app (pad + PDF + SHA-256). OTP SMS **opcional por trámite** (`requiere_otp_firma`). eIDAS cualificada y TSP **fuera de mandato general v1** (mejora probatoria futura). Cert. Marta no sustituye firma del cliente (solo escritos/contrafirma posteriores).
- **Alternativas:** OTP siempre on; DocuSign/Signaturit (avanzada); solo checkbox sin PDF.
- **Consecuencias:** Sin OTP el enlace portal ≈ identidad del firmante (riesgo residual documentado en `docs/compliance/04-matriz-firmas.md`). Coste Twilio solo si OTP on. Veredicto: `docs/compliance/00-veredicto-firmas-y-cifrado.md`.

## ADR-005 — Cobros Stripe + facturación Holded

- **Estado:** aceptada
- **Fecha:** 2025–2026
- **Contexto:** Cobro al cliente y factura legal en Canarias (exento).
- **Decisión:** Stripe Checkout/webhook para tarjeta; Holded para contacto/factura/cobros; cobro manual posible.
- **Alternativas:** Solo Holded payments; Stripe Invoicing.
- **Consecuencias:** Sync estados Holded; mock v1 en dev; API v2 en prod.

## ADR-006 — Notificaciones: email + WhatsApp; SMS solo OTP

- **Estado:** aceptada
- **Fecha:** 2026
- **Contexto:** Canales que ya usa el despacho; controlar coste.
- **Decisión:** Avisos por email/WhatsApp según canales del expediente; SMS reservado a OTP.
- **Alternativas:** SMS para todos los avisos.
- **Consecuencias:** Plantillas Meta; techo coste mensajería.

## ADR-007 — Realtime con Mercure

- **Estado:** aceptada
- **Fecha:** 2026
- **Contexto:** Portal y despacho necesitan ver avances sin refresh duro.
- **Decisión:** Hub Mercure + JWT publisher/subscriber; poll 8 s como respaldo en portal.
- **Alternativas:** Solo polling; WebSockets propios.
- **Consecuencias:** Servicio Docker extra; CORS Mercure en env.

## ADR-008 — Entornos solo dev y prod

- **Estado:** aceptada
- **Fecha:** 2026-10-03
- **Contexto:** VPS actual servía de “staging” compartido.
- **Decisión:** Nombrar **prod** al VPS (`app.martamelianguerraabogados.com`); sin staging intermedio. Scripts pueden seguir llamándose `*staging*`.
- **Alternativas:** Mantener staging + prod separados.
- **Consecuencias:** Limpieza BD antes de datos reales; cuidado al experimentar en prod.

## ADR-009 — Conventional Commits en inglés

- **Estado:** aceptada
- **Fecha:** 2026-10-03
- **Contexto:** Agentes y humanos necesitan historial predecible.
- **Decisión:** Conventional Commits EN + subject ≤72 + body si hace falta (CODE_STYLE).
- **Alternativas:** Mensajes libres en español.
- **Consecuencias:** Hooks/CI pueden validar formato más adelante.

## ADR-010 — Observabilidad: Sentry elegido; analytics TBD

- **Estado:** aceptada (parcial)
- **Fecha:** 2026-10-03
- **Contexto:** Prod sin error tracking centralizado.
- **Decisión:** Adoptar Sentry; analytics sin herramienta aún.
- **Alternativas:** Solo logs Docker; GlitchTip self-hosted.
- **Consecuencias:** Fase 3 del plan; cableado [PENDIENTE].

## ADR-011 — Ámbito jurídico activo = extranjería hasta OK clienta

- **Estado:** aceptada
- **Fecha:** 2026-10-03
- **Contexto:** Catálogo y Mercurio orientados a extranjería; otros servicios deseados después.
- **Decisión:** No implementar gestión de trámites no extranjería hasta visto bueno de la clienta.
- **Alternativas:** Generalizar ya el modelo de trámites genéricos.
- **Consecuencias:** Fase 5 bloqueada; copy Mercurio aceptable en v1.

## ADR-012 — Documentos: disponibles + solicitud (sin opcionales)

- **Estado:** aceptada
- **Fecha:** 2026-12-06
- **Contexto:** La plantilla acumulaba muchos documentos «opcionales» que ensuciaban el checklist y la completitud.
- **Decisión:** En plantilla, `activo_por_defecto` (ex-`obligatorio`). Baseline nace activo en el expediente (**obligatorio**, inamovible). El resto queda en **documentos disponibles** y la abogada lo **solicita** a demanda. Todo documento del checklist bloquea el avance a tramitación. Se puede **dejar de solicitar** / **eliminar** (añadidos) borrando del checklist; si hay adjuntos, se eliminan tras confirmación en UI.
- **Alternativas:** Mantener opcional no bloqueante; activar todo a demanda sin baseline; soft-flag sin borrar.
- **Consecuencias:** `GET .../documentacion` expone `documentosDisponibles` + flags `puedeQuitar`/`quitarAccion`; `POST .../documentos/activar`; `DELETE .../documentos/{id}`; reconciliación no reinyecta disponibles; Mercurio no cambia.

## ADR-013 — Cifrado envelope de todo el storage de ficheros

- **Estado:** aceptada
- **Fecha:** 2026-12-08
- **Contexto:** Pasaportes/DNI y docs de expediente en `var/` en claro; el cliente puede subir cualquier binario en checklist/carta → cifrado selectivo por tipo documental no es viable.
- **Decisión:** Envelope encryption (libsodium) transparente en `ExpedienteFileStorage`, `ClienteFileStorage`, `GastoFileStorage`. KEK en `DOCUMENT_ENCRYPTION_KEY`. Logo/sello despacho en `public/storage` sin cifrar. PII en columnas BD en fase siguiente.
- **Alternativas:** Solo cifrado de disco VPS; cifrar solo carpeta identidad; S3 SSE sin object storage hoy.
- **Consecuencias:** Pérdida de KEK = datos irrecuperables; backups deben incluir procedimiento de clave; migración `app:crypto:migrate-files`.

## ADR-014 — Portal: enlace `access_token` estable + hash de lookup

- **Estado:** aceptada
- **Fecha:** 2026-12-08
- **Contexto:** Rotar el token rompería bookmarks y avisos. SECURITY pedía TTL; capa cifrado priorizaba enlace estable.
- **Decisión:** Enlace estable durante la vida del expediente; regeneración solo manual (fuga/cierre). Lookup por `access_token_hash` (HMAC); valor opaco sigue en URL. Rate limit en `/api/acceso/*`.
- **Alternativas:** TTL/rotación periódica; cuenta cliente + login.
- **Consecuencias:** Token filtrado = acceso hasta regenerar; endurecer con rate limit + (opcional) OTP en firmas.
