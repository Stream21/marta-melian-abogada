# TRD — Técnico

> Producto → [PRD.md](PRD.md) · Datos → [DATABASE.md](DATABASE.md) · API → [API.md](API.md) · Deploy → [DEPLOYMENT.md](DEPLOYMENT.md)

## Stack

| Capa | Tecnología | Versión / nota |
|------|------------|----------------|
| Backend | Symfony + PHP | Symfony **7.4.\*** · PHP **≥8.4** |
| ORM | Doctrine ORM + Migrations | ORM 3 · PostgreSQL **16** |
| Auth staff | Lexik JWT | `token_ttl: 3600` s (1 h) |
| Frontend | React + TS + Vite | React **18** · TanStack Router/Query · Tailwind 3 · shadcn/ui |
| Realtime | Mercure (dunglas/mercure) | Hub Docker puerto **3000** (dev) |
| Pagos | Stripe Checkout + webhook | PHP SDK |
| Facturación | Holded API v2 (prod) / mock v1 (dev) | Timeout HTTP **15 s** |
| SMS / WhatsApp | Twilio | SMS = solo OTP firma; WA = avisos |
| Correo | Symfony Mailer | Dev: Mailpit · Prod: Brevo/SES/[PENDIENTE proveedor fijo] |
| PDF | Dompdf | Escritos / firmados |
| OCR cliente | tesseract.js (browser) | Identidad en portal |
| Contenedores | Docker Compose v2 | WSL Ubuntu; no `docker-compose` v1 |
| Observabilidad | Sentry | Elegido; **no cableado** → [PENDIENTE] |
| Analytics | — | Herramienta no elegida → [PENDIENTE] |

## Arquitectura

Hexagonal (Dependency Rule):

- **Domain** (`src/Domain/`) — entidades, VOs, excepciones, interfaces de repositorio. Sin frameworks.
- **Application** (`src/Application/`) — UseCases, DTOs, Ports, Services. Solo Domain.
- **Infrastructure** (`src/Infrastructure/`) — Controllers Symfony, Doctrine, Voters, ApiClients, UI React en `frontend/`.

Controllers: request → UseCase → response. Repos: interfaz en Domain, impl en `Infrastructure/Persistence/Doctrine`.

## Estructura de carpetas

```
bufete-app-marta/
├── src/{Domain,Application,Infrastructure}/
├── frontend/src/{routes,pages,components,api,hooks,contexts}/
├── config/          # Symfony
├── migrations/      # Doctrine
├── tests/
├── docker/          # nginx, php uploads.ini, ngrok, …
├── docs/            # Esta documentación
├── docker-compose.yml
└── Dockerfile
```

Frontend: `routes/` stubs ~10 líneas · `pages/` ≤~150 líneas · UI tokens en `index.css`. Reglas Cursor: `.cursor/rules/`.

## Runtime (dev)

| Servicio | Puerto host | Rol |
|----------|-------------|-----|
| nginx → php-fpm | **8080** | API `/api/*`, `/health` |
| node (Vite) | **5173** | SPA; proxy API/Mercure |
| postgres | **5432** | BD |
| mercure | **3000** | SSE/realtime |
| mailpit | **8025** UI / **1025** SMTP | Correo capturado |
| ngrok (profile) | **4040** | Túneles webhooks/móvil |

Prod: VPS Docker (PHP-FPM, Nginx, PostgreSQL 16, Mercure, frontend build). URL: `https://app.martamelianguerraabogados.com`. Entornos solo **dev** y **prod** (ver DEPLOYMENT).

## Requisitos no funcionales (cifras)

| Requisito | Valor |
|-----------|-------|
| JWT staff TTL | **3600 s** |
| OTP firma | **6** dígitos · válido **10 min** · sesión OTP **30 min** · máx. **5** intentos |
| Token acceso cliente | `bin2hex(random_bytes(32))` · **sin TTL en código** (válido mientras exista en expediente) |
| Upload PHP | `upload_max_filesize=32M` · `post_max_size=64M` · `max_file_uploads=50` · `max_execution_time=300` |
| Holded HTTP timeout | **15 s** |
| Portal poll | ~**8 s** en fases activas (+ Mercure) |
| Dashboard refetch | **60 s** |
| Techo coste infra+mensajería | **€90–100/mes** (base ~€56/mes sin IVA @ 1.000 WA + 100 SMS OTP + Hetzner ~$25; margen Stripe y resumen clienta en `docs/guides/COSTES_INFRAESTRUCTURA.md`) |
| Latencia p95 / uptime / RPO-RTO | [PENDIENTE] |
| Retención logs / backups | Backup existe en VPS; política exacta [PENDIENTE] |

## Si cae cada servicio

| Servicio | Efecto | Degradación / acción |
|----------|--------|----------------------|
| PostgreSQL | App inutilizable | Restaurar backup VPS; no hay BD managed externa |
| Stripe | No Checkout; webhook no confirma pagos tarjeta | Cobro **manual** + sync Holded; reintentar webhook |
| Holded | No factura/contacto/cobro remoto | Cobro puede quedar local; estados Holded pendientes; re-sync manual `sincronizar-holded` |
| Twilio SMS | No OTP firma | Cliente no firma remotamente; bypass: [guides/OTP_TWILIO_BYPASS.md](guides/OTP_TWILIO_BYPASS.md) |
| Twilio WhatsApp | Pierde avisos WA | Email si canal activo; reenvío enlace desde staff |
| Mailer | Pierde avisos email | WhatsApp si canal activo; Mailpit solo en dev |
| Mercure | Sin push tiempo real | Portal sigue con poll 8 s; staff sin live |
| Nginx/PHP | API caído | SPA puede cargar estáticos; operaciones fallan |
| Sentry | N/A aún | Logs servidor únicamente |

## Restricciones

1. Un despacho por instancia (no multi-tenant).
2. Fiscalidad instancia actual: Canarias / exento IVA-IGIC (`HOLDED_TAX_*`).
3. SMS Twilio **solo** OTP; no usarlo para marketing.
4. Trámites no extranjería: no implementar hasta OK clienta ([PRD](PRD.md)).
5. Compose: preferir `docker compose` v2 / `scripts/docker-up.sh` — evitar Compose v1 (`ContainerConfig` errors).
6. Domain no importa Infrastructure/Application.
7. Secretos solo en env / JWT keys en `config/jwt/` — ver [SECURITY.md](SECURITY.md).
8. Almacenamiento ficheros: volumen `public/storage` (no S3 en v1).

## Credenciales y guías operativas

Valores de ejemplo y cómo obtener sandboxes: `docs/guides/ENV_DESARROLLO.md` (contenido a reabsorber en DEPLOYMENT; no duplicar aquí).
