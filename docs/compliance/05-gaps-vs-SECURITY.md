# Gaps vs SECURITY.md → fases del plan

| Ítem SECURITY / hallazgo | Severidad | Fase plan | Estado tras implementación |
|--------------------------|-----------|-----------|----------------------------|
| Ficheros `var/*` en claro | Alta | Paso 2 | Cifrado envelope total FileStorage |
| PII columnas en claro | Alta | Paso 4 | Cifrado campos + blind index |
| Sin Voters / ROLE_ADMIN sin matriz | Alta | Paso 3 | Voters + IsGranted ADMIN en config sensible |
| Sin AuditLog de descargas | Media | Paso 3 | Tabla `document_access_log` |
| Headers CSP/HSTS/X-Frame | Media | Paso 3 | Nginx + doc CORS |
| Rate limit login / `/api/acceso` | Media | Paso 3 | Rate limiter app |
| `access_token` clear immortal | Alta | Paso 3 | Hash lookup + enlace estable |
| JWT `localStorage` XSS | Media | Paso 3 | CSP + decisión cookie httpOnly documentada |
| ARCO / DSAR / retención | Media | Paso 4 | Procedimiento + use cases |
| Runbook brecha AEPD 72h | Media | Paso 0/5 docs | `06-runbook-brecha.md` |
| Backup incluye `var/` + restore | Alta | Paso 1 | Guía backup/restore |
| Limpieza BD prod prueba | Alta | Paso 1 | Checklist DEPLOYMENT |
| `composer`/`npm audit` gate | Baja | Paso 5 | CI workflow |
| Tests cobro/OTP/webhook | Media | Paso 5 | PHPUnit críticos |
| Cancelado no enforced | Media | Paso 5 | `AssertExpedienteOperativo` |
| TSP / eIDAS cualificada | — | Paso 6 | Fuera mandato general |
| PAdES cert Marta | — | Paso 6 | Opcional posteriores |
| MFA / Sentry | Baja-P2 | Paso 6 | Documentado |

Detalle vivo: [SECURITY.md](../SECURITY.md) · plan ejecución en Cursor `audit_legal_seguridad`.
