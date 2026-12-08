# PROGRESS

> Plan → [IMPLEMENTATION_PLAN.md](IMPLEMENTATION_PLAN.md) · Producto → [PRD.md](PRD.md)  
> Actualizar al cerrar cada sesión de agente (ritual abajo).

## Estado actual (2026-12-08)

| Área | Estado |
|------|--------|
| Ciclo expediente extranjería (contratación→resolución) | Operativo en código |
| Portal cliente por token | Operativo |
| Stripe + Holded (mock dev / v2 prod) | Operativo |
| Twilio WA + SMS OTP | Operativo |
| Dashboard, clientes, gastos, facturación, config | Operativo |
| Prod VPS | Desplegado; BD a limpiar de datos prueba |
| Docs agente (`docs/*` + AGENTS) | Compactar A hecho (Fase 0 cerrada) |
| Sentry / analytics | No implementado |
| CI automatizada | No |
| Métricas de éxito | No definidas |
| Otros ámbitos jurídicos | Esperando OK clienta |

## Hecho (v1 código)

- Auth JWT staff · alta expediente · fases y subfases tramitación Mercurio  
- Firmas PDF + OTP · cobros manual/Stripe · sync Holded  
- Documentación, requerimientos, escritos, resolución, notas, archivo ZIP  
- Catálogo servicios/trámites/plantillas · despacho config  
- Mercure · Mailer · tests PHPUnit parciales (notificaciones, Holded, KPIs, …)  
- Docker dev + scripts deploy VPS  
- Compactar harness agente (Fase 0): sin stub `ARCHITECTURE.md`; rules slim; guides keep + NGROK Compose v2; ui-ux stacks solo react/shadcn/html-tailwind  

## Pendiente

| Item | Ref |
|------|-----|
| Limpieza BD prod + procedimiento formal | Plan F1 · DEPLOYMENT |
| Definir métricas PRD | PRD |
| Cablear Sentry | Plan F3 · ADR-010 |
| Elegir analytics | ADR-010 |
| CI PHPUnit + lint | Plan F2 |
| Security headers / rate limit / access_token hash | Hecho (nginx + SimpleRateLimiter + ADR-014) |
| Cifrado `var/` + PII campos + docs compliance | Hecho (ADR-013 · `docs/compliance/` · CryptoPort) |
| Backup/restore + higiene prod | Guías BACKUP_RESTORE + PROD_HYGIENE_CHECKLIST |
| CI GitHub Actions | `.github/workflows/ci.yml` |
| DSAR export/anonimizar | `/api/clientes/{id}/dsar/*` (ROLE_ADMIN) |
| Gate asesor RGPD sobre compliance | Pendiente OK externo |
| E2E automatizado | TESTING |

## Trampas conocidas

1. **Compose v1** (`docker-compose`) → `KeyError: ContainerConfig`. Usar `docker compose` v2 o `scripts/docker-up.sh`.
2. **Permisos `www-data`** en VPS tras `cache:clear` como root → portal “enlace no válido” / storage. Ver DEPLOYMENT / guía staging.
3. **JWT en localStorage** → cuidado XSS.
4. **Holded sin sandbox** → mock en dev; prefijo `HOLDED_ENV_PREFIX` si se comparte cuenta demo.
5. **SMS ≠ WhatsApp**: SMS solo OTP; no reutilizar para avisos.
6. **`/agenda`** redirige a expedientes (ruta legacy).
7. Scripts `*staging*` = **prod** (ADR-008).
8. Shapes JSON de error heterogéneos entre controllers (API.md).

## Ritual de cierre de sesión

Al terminar (agente o humano):

1. Actualizar **esta** sección Hecho/Pendiente/Trampas si cambió algo.
2. Si hubo decisión de diseño/producto → ADR en DECISIONS.md.
3. Si cambió alcance → PRD; si API → API.md; si esquema → DATABASE.md + migración.
4. Dejar `[PENDIENTE]` explícitos, no supuestos.
5. `git status`: no commitear `.env` ni PEM.
6. Anotar en el mensaje de commit el *por qué* (CODE_STYLE).
7. Memoria Cursor: ritual corto en `docs/guides/CLAUDE_MEM.md` (siguiente paso + `work_state` si aplica; no matar el worker).
