# DATABASE — PostgreSQL 16

> Stack → [TRD.md](TRD.md) · Auth app-level → [SECURITY.md](SECURITY.md)  
> Motor: **PostgreSQL 16** en el mismo VPS/Docker. Mapeo Doctrine en `src/Infrastructure/Persistence/Doctrine/Entity/`.

## Modelo (tablas)

### Núcleo

| Tabla | PK | Rol |
|-------|----|-----|
| `app_user` | UUID string 36 | Staff (email único, password hash, roles JSON) |
| `cliente` | UUID 36 | Persona; PII; `holded_contact_id` |
| `expediente` | UUID 36 | Agregado central: fase, estado, pago, `access_token`, FKs cliente/trámite/servicio |
| `payment` | UUID 36 | Cobros (Stripe/manual), estado Holded, `cuota_numero` |
| `invoice` | UUID 36 | Factura local ligada a flujo Holded/[legado] |
| `gasto` | UUID 36 | Gastos despacho + path PDF factura |
| `despacho_config` | UUID 36 | Branding/datos despacho (singleton lógico) |
| `nacionalidad` | UUID 36 | Catálogo (`codigo` único) |
| `area_juridica` | UUID 36 | Catálogo (`codigo` único) |

### Catálogo servicios / trámites

| Tabla | Relación |
|-------|----------|
| `servicio` | Nombre único case-insensitive (`LOWER(TRIM(nombre))`) |
| `tramite` | FK → `servicio`; único `(servicio_id, LOWER(TRIM(nombre)))` |
| `tramite_documento_requerido` | FK → `tramite` CASCADE · `activo_por_defecto` (baseline vs carta) |
| `servicio_documento_requerido` | FK → `servicio` CASCADE · `activo_por_defecto` (baseline vs carta) |
| `escrito_plantilla` | Único `(tramite_id, tipo)` CASCADE |
| `hoja_encargo_plantilla` | Único `tramite_id` |
| `tramite_campo_formulario` / `servicio_campo_formulario` | Campos dinámicos CASCADE |

### Por expediente

| Tabla | Notas |
|-------|-------|
| `expediente_contratacion_paso` | Único `(expediente_id, paso)` · CASCADE |
| `expediente_firma_documento` | Único `(expediente_id, tipo_escrito)` |
| `expediente_firma_otp` | Hash OTP, intentos, expiración |
| `expediente_hito` | Auditoría/timeline · CASCADE |
| `notificacion_hito_leida` | FK → hito |
| `expediente_documento_requerido` | Checklist **activo** (solo docs activados; todos bloquean avance) |
| `expediente_documento_entregado` | Uniques parciales por doc requerido |
| `expediente_documento_archivo` | Paths de ficheros (binario en disco) |
| `expediente_escrito` | Escritos generados |
| `expediente_presentacion_telematica` | Único por expediente |
| `expediente_requerimiento_mercurio` | Reqs Mercurio |
| `expediente_requerimiento_documento` / `_campo` | Hijos del requerimiento |
| `expediente_resolucion` | Único por expediente |
| `expediente_recordatorio_futuro` | Único por expediente |
| `expediente_nota` | Notas internas · CASCADE |
| `notificacion_vencimiento_enviada` | Único `(expediente_id, fecha_vencimiento, dia_relativo)` |
| `messenger_messages` | Cola Symfony Messenger |

**Ficheros:** paths en columnas (`*_path`); bytes en disco bajo `var/expedientes|clientes|gastos/` (cifrado app ADR-013) y branding en `public/storage/despacho/`, no en BYTEA.

## Relaciones clave

```
servicio 1──* tramite 1──* (docs req, plantillas, campos)
cliente 1──* expediente *──1 tramite/servicio (SET NULL on delete)
expediente 1──* payment | contratacion_paso | hito | docs | reqs | notas
expediente 1──0..1 presentacion | resolucion | recordatorio
requerimiento 1──* documento | campo
```

Enums de negocio viven en PHP (`EstadoExpediente`, `FaseNegocioExpediente`, …) y se persisten como **string**; no ENUM PG.

## Reglas que impone la BD

| Regla | Dónde |
|-------|--------|
| Email staff único | `app_user.email` UNIQUE |
| `access_token` único (nullable) | `UNIQ_EXPEDIENTE_ACCESS_TOKEN` |
| Teléfono cliente único si no null | índice parcial `UNIQ_CLIENTE_TELEFONO` |
| Un paso contratación por tipo | `UNIQ_CONTRATACION_EXPEDIENTE_PASO` |
| Una firma por tipo escrito | `UNIQ_EXP_FIRMA_TIPO` |
| Una presentación / resolución / recordatorio por exp. | uniques dedicados |
| Nombre servicio/trámite sin duplicar (ci) | índices `LOWER(TRIM(...))` |
| Borrado expediente | CASCADE en pasos, hitos, notas (y FKs equivalentes) |
| Borrado cliente/trámite desde expediente | `ON DELETE SET NULL` en FKs del expediente |

Duplicados de documento identidad/teléfono también se bloquean en **Application** (excepciones de dominio), no solo en BD.

## Row Level Security

**No aplica.** No hay RLS de PostgreSQL. Autorización en Symfony (JWT staff + token expediente en Application). Toda la app usa un rol de conexión BD de servicio.

## Convenciones

| Tema | Convención |
|------|------------|
| Nombres tabla/columna | `snake_case` singular (`expediente`, `cliente_id`) |
| IDs | UUID string **36** (Ramsey), no serial |
| Fechas | `DATETIME_IMMUTABLE` / `DATE_IMMUTABLE` |
| Dinero | `DECIMAL(10,2)` honorarios; `payment.amount` como string en ORM |
| JSON | roles, calendario pagos, canales, opciones de campo |
| ORM Domain | Entidad de dominio pura ≠ `*Orm` en Infrastructure |
| Idioma esquema | Español en tablas de negocio; `payment`/`invoice`/`app_user` en inglés (legado) |

## Migraciones

- Carpeta: `migrations/VersionYYYYMMDDHHMMSS.php`
- Aplicar: `docker compose exec php php bin/console doctrine:migrations:migrate --no-interaction`
- Diff (solo si el agente mantiene el esquema): `doctrine:migrations:diff` → revisar SQL a mano
- Toda feature con cambio de esquema **incluye** migración en el mismo cambio
- `down()` debe existir; rollback = migrar a versión anterior en ventana de mantenimiento

## Copias de seguridad

| Qué | Estado |
|-----|--------|
| Snapshots / backup VPS | **Existe** (coste ~€3/mes en estimación) |
| Qué incluye (PG + `var/` + `public/storage`) | [guides/BACKUP_RESTORE.md](guides/BACKUP_RESTORE.md) |
| Frecuencia / retención / prueba de restore | Guía BACKUP_RESTORE; RPO/RTO a acordar |
| Limpieza BD prod (datos de prueba) | [guides/PROD_HYGIENE_CHECKLIST.md](guides/PROD_HYGIENE_CHECKLIST.md) |

No hay réplica managed ni Point-in-Time Recovery externo en v1.
