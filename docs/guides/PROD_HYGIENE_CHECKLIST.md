# Checklist higiene producción (antes de datos reales)

**No ejecutar purge en prod sin backup verificado.** Scripts `*staging*` = prod (ADR-008).

## 1. Backup

- [ ] `docs/guides/BACKUP_RESTORE.md` ejecutado; artefactos en Storage Box / disco seguro
- [ ] KEK / `.env` / JWT PEM respaldados aparte

## 2. Limpieza BD de prueba

Opciones (elegir una, con OK de Marta):

| Opción | Cuándo |
|--------|--------|
| `scripts/deploy-and-purge-staging.sh` | Wipe completo + redeploy (destructivo) |
| SQL selectivo | Borrar clientes/expedientes de prueba conservando `app_user` y catálogo |

Tras limpieza:

- [ ] `doctrine:migrations:status` al día
- [ ] Crear usuario staff real con **ROLE_ADMIN** si hace falta (`app:create-user`) — config despacho y DSAR lo requieren
- [ ] Catálogo trámites/servicios extranjería cargado

## 3. Secretos y flags

- [ ] `APP_ENV=prod` · `APP_DEBUG=0`
- [ ] HTTPS en `FRONTEND_*` / Mercure públicos
- [ ] Holded: API real (no `HOLDED_API_BASE_URL=.../api/mock/...`); `HOLDED_ENV_PREFIX` vacío en prod
- [ ] Stripe keys **live** solo cuando se cobren clientes reales; webhook secret rotado
- [ ] Twilio credenciales prod; SMS solo OTP
- [ ] `DOCUMENT_ENCRYPTION_KEY` y `SEARCH_INDEX_KEY` generados (32 bytes base64)
- [ ] `JWT_PASSPHRASE` y PEM no son los de desarrollo compartido

Generar claves:

```bash
# 32 bytes base64
php -r 'echo base64_encode(random_bytes(32)), PHP_EOL;'
```

## 4. Post-arranque

- [ ] `GET /health` OK
- [ ] Login staff · alta expediente test · portal · descarga doc cifrada
- [ ] Mock Holded **no** alcanzable públicamente o key fuerte + preferible deshabilitar rutas mock en prod
- [ ] Headers seguridad visibles (CSP/HSTS)

## 5. Registro

Fecha: ________ · Operador: ________ · Notas: ________
