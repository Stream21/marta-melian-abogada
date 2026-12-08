# DEPLOYMENT

> Secretos → [SECURITY.md](SECURITY.md) · Stack → [TRD.md](TRD.md)  
> Guía histórica detallada: `docs/guides/DEPLOY_STAGING.md` (nombre “staging” = **prod** actual). Credenciales sandbox: `docs/guides/ENV_DESARROLLO.md`.

## Entornos

| Nombre | Dónde | URL | Compose |
|--------|-------|-----|---------|
| **dev** | PC/WSL Docker | API `http://localhost:8080` · SPA `http://localhost:5173` · Mailpit `8025` | `docker compose up -d` (+ profile `ngrok` si hace falta) |
| **prod** | VPS `/opt/bufete-app` | `https://app.martamelianguerraabogados.com` | `docker compose -f docker-compose.yml -f docker-compose.staging.yml` |

No hay staging aparte. Scripts/docs que digan “staging” = este prod.  
HTTPS: Caddy → `127.0.0.1:8088` (nginx Docker). Path VPS IP histórica en guía staging.

## Del commit a producción

```
dev → git push (GitHub) → SSH VPS → git pull → bash scripts/deploy-staging.sh
```

Atajo desde PC (tras push): `bash scripts/remote-deploy-staging.sh`

`deploy-staging.sh` hace: comprobar claves cifrado · `npm ci` + build frontend · build php · up servicios · `composer install` · JWT si faltan · migraciones · `cache:clear --env=prod` · `app:crypto:migrate-files` · permisos `www-data` · health. **No toca** `.env` del servidor.

| Tipo de cambio | Acción |
|----------------|--------|
| PHP/API | pull + deploy script |
| Frontend | pull + deploy (obligatorio rebuild `dist`) |
| Migración | incluida en deploy |
| Solo docs | no deploy |
| `.env` servidor | editar a mano + reiniciar `php` (y mercure si cambia secret) |
| Primera vez post-compliance | añadir `DOCUMENT_ENCRYPTION_KEY` + `SEARCH_INDEX_KEY` **antes** del deploy |

Smoke: `curl -s https://app.martamelianguerraabogados.com/health` → `{"status":"ok",…}` · login · enlace portal si tocaste pagos.

### Cómo desplegar desde el PC (WSL)

```bash
# 1. Código en GitHub
git push origin main

# 2. (Solo la primera vez tras ADR-013) claves en el VPS — NO en git
ssh -i ~/.ssh/hetzner-bufete root@178.104.183.66
cd /opt/bufete-app
docker compose -f docker-compose.yml -f docker-compose.staging.yml exec -T php \
  php -r 'echo base64_encode(random_bytes(32)), PHP_EOL;'   # dos veces
nano .env   # DOCUMENT_ENCRYPTION_KEY=...  SEARCH_INDEX_KEY=...
# Si tocaste .env con la app ya arriba: reinicia php para recargar env
docker compose -f docker-compose.yml -f docker-compose.staging.yml up -d php
exit

# 3. Pull + build + migrate + cifrar var/
bash scripts/remote-deploy-staging.sh
```

Si el deploy falla por claves: el script sale con error y no sigue. Guarda las KEK aparte (backup cifrado); sin ellas los ficheros de `var/` no se recuperan.

## Variables de entorno (nombres, sin valores)

### Core
`APP_ENV` · `APP_DEBUG` · `APP_SECRET` · `DEFAULT_URI` · `DATABASE_URL` · `POSTGRES_DB` · `POSTGRES_USER` · `POSTGRES_PASSWORD`

### JWT / Mercure
`JWT_SECRET_KEY` · `JWT_PUBLIC_KEY` · `JWT_PASSPHRASE` · `MERCURE_URL` · `MERCURE_PUBLIC_URL` · `MERCURE_JWT_SECRET` · `MERCURE_CORS_ORIGINS`

### Frontend redirects
`FRONTEND_BASE_URL` · `FRONTEND_SUCCESS_URL` · `FRONTEND_CANCEL_URL`

### Integraciones
`HOLDED_API_KEY` · `HOLDED_API_BASE_URL` · `HOLDED_MOCK_KEY` · `HOLDED_TAX_PERCENT` · `HOLDED_TAX_KEY` · `HOLDED_ENV_PREFIX`  
`STRIPE_SECRET_KEY` · `STRIPE_PUBLISHABLE_KEY` · `STRIPE_WEBHOOK_SECRET`  
`TWILIO_ACCOUNT_SID` · `TWILIO_AUTH_TOKEN` · `TWILIO_WHATSAPP_FROM` · `TWILIO_SMS_FROM`  
`MAILER_DSN` · `MAILER_FROM` · `MAILER_FROM_NAME`

### Cifrado / índices (obligatorio en prod desde compliance 2026-12)
`DOCUMENT_ENCRYPTION_KEY` · `SEARCH_INDEX_KEY`  
(32 bytes en base64 cada una; ver `.env.example` y [guides/PROD_HYGIENE_CHECKLIST.md](guides/PROD_HYGIENE_CHECKLIST.md))

### Dev only
`NGROK_AUTHTOKEN` · `NGROK_API_URL` · `NGROK_FRONT_URL` · `NGROK_MERCURE_URL`

Prod tipico: `APP_ENV=prod` · `APP_DEBUG=0` · URLs HTTPS del dominio · Holded v2 real (no mock) · Mailer no-Mailpit · claves cifrado definidas.

## Migraciones

```bash
docker compose exec php php bin/console doctrine:migrations:migrate --no-interaction
# prod: vía deploy-staging.sh o exec en compose staging
docker compose exec php php bin/console doctrine:migrations:status
```

Si falla: no forzar; inspeccionar SQL; restaurar backup si quedó a medias.

## Marcha atrás

| Fallo | Rollback |
|-------|----------|
| Código malo | `git revert` / `git checkout` commit previo en VPS + redeploy |
| Migración | `doctrine:migrations:migrate prev` en mantenimiento · o restore PG |
| Frontend roto | redeploy commit anterior (rebuild dist) |
| `.env` mal | restaurar backup del fichero (no está en git) |

**Nunca** `git clean -fd` a ciegas en VPS (borra uploads).  
Limpieza BD datos de prueba: checklist formal en [guides/PROD_HYGIENE_CHECKLIST.md](guides/PROD_HYGIENE_CHECKLIST.md) — siempre backup primero (`scripts/deploy-and-purge-staging.sh` existe; revisar antes de usar).  
Backup/restore (PG + `var/`): [guides/BACKUP_RESTORE.md](guides/BACKUP_RESTORE.md).

## Vigilancia

| Señal | Cómo |
|-------|------|
| Salud | `GET /health` |
| Logs | `docker compose … logs -f nginx php` |
| Correo dev/prod-test | Mailpit host:8025 (si sigue expuesto) |
| Errores app | [PENDIENTE] Sentry |
| Disco/storage permisos | `www-data` en `public/storage` y `var/*` (ver guía staging) |
| Caddy/HTTPS | `systemctl status caddy` |

Techo coste: €90–100/mes ([TRD](TRD.md); desglose y margen Stripe en [guides/COSTES_INFRAESTRUCTURA.md](guides/COSTES_INFRAESTRUCTURA.md)).
