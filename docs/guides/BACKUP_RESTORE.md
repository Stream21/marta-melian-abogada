# Backup y restore (prod / VPS)

Incluye **PostgreSQL** y ficheros de **`var/`** (expedientes, clientes, gastos). Logo despacho en `public/storage` es secundario.

## Qué respaldar

| Activo | Ruta / origen | Notas |
|--------|---------------|-------|
| Base de datos | Postgres contenedor / servicio | `pg_dump` custom o plain SQL |
| Docs cliente/expediente | `var/expedientes/`, `var/clientes/`, `var/gastos/` | Cifrados en app si KEK activa (ADR-013) |
| Branding | `public/storage/despacho/` | Sin cifrado app |
| Secretos | `.env` prod + JWT PEM + KEK | **Fuera de git**; backup cifrado aparte |
| KEK | `DOCUMENT_ENCRYPTION_KEY` | Sin ella los blobs de `var/` no se descifran |

## Backup (ejemplo en VPS)

```bash
# Fecha
STAMP=$(date -u +%Y%m%dT%H%M%SZ)
OUT=/var/backups/bufete/$STAMP
mkdir -p "$OUT"

# Postgres (ajustar nombre contenedor/compose)
docker compose exec -T postgres pg_dump -U "$POSTGRES_USER" "$POSTGRES_DB" | gzip > "$OUT/db.sql.gz"

# Ficheros
tar -C /app -czf "$OUT/var-files.tgz" var/expedientes var/clientes var/gastos
tar -C /app -czf "$OUT/public-storage.tgz" public/storage || true

# Verificar tamaños
ls -lh "$OUT"
```

Frecuencia sugerida: **diario** snapshots + retención ≥ 7–14 días (ajustar coste Hetzner).  
Cifrado del archivo de backup en reposo del Storage Box: activar según proveedor (además del cifrado app).

## Restore (entorno desechable primero)

1. Parar escritura app (mantenimiento).
2. Restaurar Postgres desde `db.sql.gz`.
3. Restaurar `var/` y `public/storage`.
4. Restaurar `.env` / KEK / PEM **coherentes** con el dump.
5. `docker compose up -d` · `php bin/console doctrine:migrations:status`.
6. Smoke: login staff, abrir expediente, descargar un PDF de identidad/firma, `/health`.

## Prueba de restore

- [ ] Fecha de última prueba: ________
- [ ] Operador: ________
- [ ] Resultado OK / fallos: ________

RPO/RTO objetivo: [PENDIENTE] acordar con Marta (p. ej. RPO 24 h).

## Relacionado

- Limpieza BD prueba: [PROD_HYGIENE_CHECKLIST.md](PROD_HYGIENE_CHECKLIST.md)
- Deploy: [../DEPLOYMENT.md](../DEPLOYMENT.md) · script destructivo `scripts/deploy-and-purge-staging.sh` (**backup primero**)
