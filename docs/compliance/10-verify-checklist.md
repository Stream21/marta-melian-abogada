# Paso 7 — Verify

- [ ] `docs/compliance/` leído por asesor (gate en 00-veredicto)
- [ ] Migraciones `Version20261208010000` + `Version20261208020000` aplicadas
- [ ] `DOCUMENT_ENCRYPTION_KEY` + `SEARCH_INDEX_KEY` en prod
- [ ] `app:crypto:migrate-files` (dry-run + real) sobre `var/`
- [ ] Grep anti-patterns: `APP_DEBUG=1` en prod; mock Holded público; plaintext nuevo en `var/` tras migrate
- [ ] Headers CSP/HSTS visibles en prod
- [ ] Rate limit: 429 en login abusivo
- [ ] DSAR export/anonimizar solo ROLE_ADMIN
- [ ] Regenerar enlace portal funciona y hash lookup OK
- [ ] PHPUnit verde (`docker compose exec php ./vendor/bin/phpunit`)
- [ ] Restore drill según BACKUP_RESTORE
- [ ] Smoke: alta → portal → firma → descarga identidad
