# IMPLEMENTATION_PLAN

> Producto → [PRD.md](PRD.md) · Hecho/pendiente vivo → [PROGRESS.md](PROGRESS.md)  
> v1 funcional ya está en código/prod. Este plan cubre **cierre operativo**, calidad y P2.

## Fase 0 — Documentación agente (esta entrega)

| # | Tarea | Hecha cuando |
|---|-------|--------------|
| 0.1 ✅ | PRD…PROGRESS + AGENTS.md + CLAUDE.md | Ficheros en repo y enlaces cruzados |
| 0.2 ✅ | Arquitectura solo en TRD (sin stub raíz) | Borrado `ARCHITECTURE.md`; README/TRD enlazan `docs/TRD.md` |
| 0.3 ✅ | Decidir fusión/borrado de `docs/guides/*` | Keep las 5 guides; fix Compose v2 + naming staging=prod; sin fusión a canónicos |

**Bloquea:** ninguna fase de código, pero agentes deben leer AGENTS antes de tocar producto.

## Fase 1 — Higiene prod (BD y secretos)

| # | Tarea | Hecha cuando |
|---|-------|--------------|
| 1.1 | Procedimiento limpieza BD prod (datos prueba) | Script o pasos en DEPLOYMENT ejecutados con backup previo |
| 1.2 | Verificar `.env` prod: `APP_DEBUG=0`, URLs HTTPS, sin mocks Holded | Checklist DEPLOYMENT en verde |
| 1.3 | Rotar secretos de demo si se usaron en prod | Nuevas claves Stripe/Twilio/JWT si aplica |
| 1.4 | Probar restore de backup | Restore en entorno desechable OK |

**Bloquea:** uso real con clienta (Fase 4) hasta 1.1–1.2.

## Fase 2 — Calidad y tests

| # | Tarea | Hecha cuando |
|---|-------|--------------|
| 2.1 | Suite PHPUnit verde en CI o local documentado | `phpunit` exit 0 |
| 2.2 | Tests UseCase críticos faltantes (alta, cobro→Holded, OTP, webhook Stripe) | Cobertura de caminos felices + 1 error cada uno |
| 2.3 | Lint frontend `npm run lint` limpio en archivos tocados | Sin errores nuevos |
| 2.4 | [PENDIENTE] Gate CI GitHub Actions | Workflow en `.github/workflows` |

**Bloquea:** merges grandes sin 2.1.

## Fase 3 — Observabilidad P2

| # | Tarea | Hecha cuando |
|---|-------|--------------|
| 3.1 | Integrar **Sentry** PHP + frontend | Errores aparecen en proyecto Sentry |
| 3.2 | Elegir analytics | Decisión en DECISIONS.md |
| 3.3 | Cablear analytics (si 3.2) | Eventos mínimos: login, alta, pago OK |

**Bloquea:** 3.2 bloquea 3.3. No bloquea operación v1.

## Fase 4 — Go-live clienta (extranjería)

| # | Tarea | Hecha cuando |
|---|-------|--------------|
| 4.1 | Catálogo trámites/servicios extranjería cargado | Clienta opera sin Excel |
| 4.2 | Plantillas WhatsApp Meta aprobadas | Avisos WA en prod |
| 4.3 | Holded cuenta real (no mock) + serie fiscal Canarias | Factura de prueba OK |
| 4.4 | Recorrido E2E: alta→portal→firma→pago→docs→tramitación | Acta en PROGRESS |
| 4.5 | Definir métricas de éxito | PRD sin `[PENDIENTE]` métricas |

**Bloquea:** expansión a otros ámbitos (Fase 5).

## Fase 5 — Otros ámbitos jurídicos

| # | Tarea | Hecha cuando |
|---|-------|--------------|
| 5.1 | Visto bueno escrito de la clienta | Nota en DECISIONS/PROGRESS |
| 5.2 | Modelar trámites no Mercurio / no extranjería | Catálogo + flujos sin romper extranjería |
| 5.3 | Ajustar copy/UI “Mercurio” donde no aplique | Sin menciones incorrectas |

**Bloqueada por:** 5.1 (explícito en PRD).

## Fase 6 — Hardening (compliance 2026-12)

| # | Tarea | Hecha cuando |
|---|-------|--------------|
| 6.1 ✅ | Security headers (HSTS, CSP) en nginx | `docker/nginx/*.conf` |
| 6.2 ✅ | Rate limit login + `/api/acceso` | `ApiRateLimitSubscriber` |
| 6.3 ✅ | `access_token` estable + hash lookup (ADR-014) | No rotación rutinaria |
| 6.4 ✅ | Voters + ROLE_ADMIN config/DSAR | `ExpedienteVoter` · DespachoConfig/DSAR |
| 6.5 ✅ | Cifrado `var/` + PII campos | ADR-013 · CryptoPort · PiiCipher |
| 6.6 | Gate asesor sobre `docs/compliance/` | OK externo pendiente |

Detalle: [compliance/README.md](compliance/README.md).

## Dependencias entre fases

```
0 → (paralelo) 1, 2, 3
1 + 2 + 4.1–4.4 → go-live
4.5 métricas cuando se acuerden
5 solo tras OK clienta
6 cuando haya ancho de banda
```
