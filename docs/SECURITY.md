# SECURITY

> API pública vs JWT → [API.md](API.md) · PII en tablas → [DATABASE.md](DATABASE.md) · Fallos de terceros → [TRD.md](TRD.md)  
> Cumplimiento / firmas / RAT → [compliance/README.md](compliance/README.md)

## Qué se protege

| Activo | Riesgo si se filtra |
|--------|---------------------|
| PII cliente (DNI/NIE, domicilio, teléfono, email, filiación) | RGPD / daño reputacional |
| Imágenes identidad + PDFs firmados + docs expediente | Suplantación / confidencialidad abogado-cliente |
| JWT staff + `access_token` portal (64 hex) | Acceso íntegro al expediente / despacho |
| OTP firma (hash en BD) | Firma no autorizada si se bypasea SMS |
| Claves Stripe/Holded/Twilio/Mercure/JWT PEM | Cobros, facturas, SMS, realtime |
| Credenciales `app_user` | Compromiso total staff |

## Autenticación

| Actor | Mecanismo | Detalle |
|-------|-----------|---------|
| Staff | Lexik JWT | Login JSON email+password · bcrypt · TTL **3600 s** · keys `config/jwt/*.pem` + `JWT_PASSPHRASE` |
| Cliente | Bearer de hecho = path token | `access_token` estable (ADR-014) · lookup por `access_token_hash` · entropía `random_bytes(32)` · regeneración manual si fuga |
| Stripe webhook | `Stripe-Signature` + `STRIPE_WEBHOOK_SECRET` | Rechazo → 400 |
| Mock Holded | header `key` = `HOLDED_MOCK_KEY` | Solo rutas `/api/mock/*` |

Frontend staff: JWT en **`localStorage`** (`bufete_jwt_token`) + cookie auxiliar. Riesgo XSS → no introducir `dangerouslySetInnerHTML` con input usuario; tipado estricto.

OTP: código 6 dígitos hasheado (`password_hash`) · 10 min · 5 intentos · sesión 30 min · solo SMS.

## Autorización

- Firewall `api`: `IS_AUTHENTICATED_FULLY` para `/api` salvo allowlist en `config/packages/security.yaml`.
- Controllers con `#[IsGranted('ROLE_USER')]`; Voters de expediente/documento para VIEW/DOWNLOAD + auditoría de acceso.
- `ROLE_ADMIN`: config despacho sensible y operaciones administrativas; `ROLE_USER` resto operativo del despacho (single-tenant).
- Portal: cualquier poseedor del token actúa como ese expediente; no hay scopes parciales.
- Un despacho = una BD: sin aislamiento multi-tenant.

## Secretos

| Secreto | Dónde |
|---------|--------|
| `APP_SECRET`, `DATABASE_URL`, `POSTGRES_PASSWORD` | `.env` (no commitear valores reales) |
| `JWT_*`, `MERCURE_JWT_SECRET` | env + PEM en disco |
| `STRIPE_*`, `HOLDED_API_KEY`, `TWILIO_*` | env |
| `MAILER_DSN` | env |
| `DOCUMENT_ENCRYPTION_KEY` | env (32 bytes base64) — KEK vault ficheros |
| `SEARCH_INDEX_KEY` | env — HMAC blind index / `access_token_hash` |

Reglas: `.env.example` solo placeholders · rotar claves tras incidente · prod con `APP_DEBUG=0` · no loguear bodies con passwords/OTP/tokens.  
Pérdida de `DOCUMENT_ENCRYPTION_KEY` = ficheros de `var/` irrecuperables (ADR-013).  
Crear usuarios: `bin/console` `app:create-user` (o comando equivalente en `CreateUserCommand`).

## Validación

- Entrada: DTOs / casts en controllers + `InvalidArgumentException` → 400.
- Dominio: excepciones de duplicado cliente, notas de devolución obligatorias, etc.
- Subidas: límites PHP/Nginx (32M/64M); normalización a PDF donde aplique (`DocumentoUploadNormalizer`).
- Webhook Stripe: verificación HMAC antes de mutar pagos.
- [PENDIENTE] Validación Symfony Validator de forma uniforme en todos los DTOs (hoy mixto).

## Cabeceras y transporte

| Tema | Estado |
|------|--------|
| HTTPS prod | Obligatorio en dominio app (terminación en VPS/proxy) |
| CORS Mercure | `MERCURE_CORS_ORIGINS` |
| CORS API | Dev: Vite proxy. Prod: same-origin API bajo el dominio app; no CORS amplio |
| Security headers (CSP, HSTS, X-Frame) | Configurados en nginx (ver `docker/nginx/*.conf`) |
| Cookies auth | Objetivo: JWT en cookie `HttpOnly`+`Secure`+`SameSite`; hoy aún hay JWT en `localStorage` — mitigar con CSP estricta hasta migración completa |

## Datos personales (RGPD)

- Base jurídica operativa: contrato / hoja de encargo + documento RGPD firmado en portal (flujo contratación).
- Minimización: SMS solo OTP; WhatsApp/email según canales del expediente.
- Derechos ARCO/supresión: procedimiento en [compliance/07-plazos-conservacion.md](compliance/07-plazos-conservacion.md) + use cases DSAR.
- Retención docs/backups: [compliance/07-plazos-conservacion.md](compliance/07-plazos-conservacion.md) · [guides/BACKUP_RESTORE.md](guides/BACKUP_RESTORE.md).
- Cifrado ficheros `var/`: ADR-013 · runbook claves en BACKUP_RESTORE.
- Transferencias: Holded, Stripe, Twilio (encargados); configurar cuentas UE cuando aplique · DPAs en [compliance/01-roles-encargados.md](compliance/01-roles-encargados.md).
- Régimen fiscal Canarias documentado en ENV; no es medida de seguridad per se.

## Dependencias

- PHP: `composer` · CI/local `composer audit` recomendado → [PENDIENTE] gate obligatorio en pipeline.
- Frontend: `npm audit` en `frontend/` → [PENDIENTE] gate.
- Imágenes Docker: pinned tags usadas (`postgres:16-alpine`, `nginx:alpine`, …); revisar CVEs al actualizar.
- No commitear `vendor/` / `node_modules/` con secretos.

## Incidentes

| Severidad | Ejemplo | Acción inmediata |
|-----------|---------|------------------|
| Crítica | Filtración `.env` / PEM JWT | Rotar todos los secretos · invalidar JWT (cambiar passphrase/keys) · regenerar `access_token` afectados · avisar clienta si hay PII |
| Alta | Webhook Stripe forjado o clave Stripe leak | Rotar `STRIPE_*` + webhook secret · revisar pagos |
| Media | Token portal filtrado (enlace reenviado) | Regenerar `access_token` del expediente · reenviar enlace |
| Baja | OTP brute force | Ya limitado a 5 intentos; revisar logs Twilio |

Runbook brecha: [compliance/06-runbook-brecha.md](compliance/06-runbook-brecha.md) (contactos AEPD a completar con asesor).  
Sentry (cuando se cablee) = canal de error tracking; no sustituye aviso legal.
