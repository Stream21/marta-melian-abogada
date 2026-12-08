# Runbook brecha de seguridad / RGPD (borrador)

Plazo de notificación a AEPD cuando proceda: **72 horas** desde conocimiento de la brecha (art. 33 RGPD). Contactos y textos finales: **completar con asesor**.

## Detección

1. Logs Docker / Caddy, Sentry (cuando exista), aviso de cliente o staff.
2. Clasificar: confidencialidad (PII/docs), integridad, disponibilidad.

## Contención inmediata

| Tipo | Acción |
|------|--------|
| `.env` / PEM JWT / KEK filtrados | Rotar secretos; invalidar JWT (passphrase/keys); rotar `DOCUMENT_ENCRYPTION_KEY` solo con procedimiento re-encrypt |
| Token portal filtrado | Regenerar `access_token` del expediente; reenviar enlace; anotar en hito |
| Cuenta staff comprometida | Desactivar usuario; rotar password; revisar `document_access_log` |
| Volumen / backup filtrado | Si cifrado vault activo y KEK seguro → riesgo residual menor; si no, asumir exposición de `var/` |

## Comunicación

- [ ] Valorar notificación AEPD (< 72 h)
- [ ] Valorar comunicación a interesados (art. 34) si alto riesgo
- [ ] Aviso interno a Marta / responsable

## Post-incidente

- Actualizar este runbook con lecciones.
- Revisar Voters, rate limits, rotación de claves.
