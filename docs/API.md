# API — HTTP JSON

> Auth → [SECURITY.md](SECURITY.md) · Flujos → [APP_FLOW.md](APP_FLOW.md) · Mapa visual: `docs/diagrams/api-endpoints-map/`  
> Base local: `http://localhost:8080` · Content-Type: `application/json` salvo `multipart/form-data` en subidas.

## Quién puede llamar

| Audiencia | Cómo | Prefijos |
|-----------|------|----------|
| Público | Sin auth | `/health`, `/api/auth/login`, `/api/acceso/*`, `/api/webhooks/*`, `/api/payments/confirm-session`, `/api/catalogos/*`, `/api/mock/*` |
| Staff | `Authorization: Bearer <JWT>` | Resto de `/api/*` |
| Stripe | Firma `Stripe-Signature` | `POST /api/webhooks/stripe` |

Staff: `IS_AUTHENTICATED_FULLY` / `ROLE_USER`. **ROLE_ADMIN** requerido para: PUT config despacho, DSAR export/anonimizar.  
Portal: rate limit en `/api/acceso/*`. Regenerar enlace: `POST /api/expedientes/{id}/regenerar-enlace`.

---

## Auth

### `POST /api/auth/login` — público

```json
// req
{ "email": "abogado@despacho.es", "password": "********" }
// res 200
{ "token": "<jwt>" }
```

Errores: 401 credenciales inválidas (handler Lexik).

### `GET /health` — público

```json
{ "status": "ok", "app": "bufete" }
```

---

## Staff — ejemplos canónicos

### Alta expediente — `POST /api/expedientes/alta` — JWT

```json
// req
{
  "clienteId": "uuid-o-null",
  "telefono": "+34600000000",
  "email": "cliente@mail.com",
  "tramiteId": "uuid",
  "honorariosAcordados": 500,
  "metodoPago": "stripe",
  "planPago": "unico",
  "numCuotas": 1,
  "notificar": true,
  "canalesNotificacion": ["whatsapp", "email"],
  "permitirDuplicado": false
}
// res 201
{
  "expediente": { "id": "…", "numero": "…", "faseNegocio": "contratacion", "accessUrl": "https://…/acceso/…" },
  "accessUrl": "https://…/acceso/…",
  "canalesNotificados": ["whatsapp", "email"]
}
```

Duplicado cliente → respuesta especial `ClienteDuplicadoJsonResponse` (no inventar shape; ver código).

### Cobro manual → Holded — `POST /api/payments/manual` — JWT

```json
// req
{ "expedienteId": "uuid", "amount": "500.00", "cuotaNumero": 1 }
// res 201
{ "success": true, "paymentId": "uuid", "pdfPath": "…", "pdfUrl": "…" }
// res 422
{ "success": false, "error": "…", "message": "…" }
```

### Grupos staff (todos JWT)

| Prefijo | Métodos típicos |
|---------|-----------------|
| `/api/expedientes` | GET list/show, POST create/alta, cancelar/reabrir, facturación, sync Holded, payments, auditoria, archivo ZIP |
| `…/contratacion` | GET, PUT condiciones-pago/datos-cliente, POST validar/devolver/{paso}, avanzar-documentacion, identidad |
| `…/documentacion` | GET (`documentos` + `documentosDisponibles`), POST docs / docs/activar, DELETE docs/{id}, validar/devolver/subir, avanzar-tramitacion |
| `…/tramitacion` | presentación, seguimiento, requerimientos (+ docs/campos/oficio/presentar), avanzar-resolucion |
| `…/resolucion` | GET/POST, gestiones, recordatorio, archivar |
| `…/escritos`, `…/notas` | CRUD / archivar |
| `/api/clientes` | CRUD, buscar, extraer-documento, sync Holded |
| `/api/servicios`, `/api/tramites` | CRUD catálogo + docs req + campos + escritos plantilla |
| `/api/gastos`, `/api/cobros`, `/api/dashboard` | listados / KPIs |
| `/api/payments` | manual, generate-link, subscription3, confirm-session (público) |
| `/api/notificaciones` | recientes, marcar leída |
| `/api/realtime/mercure-token*` | JWT Mercure staff |
| `/api/config/despacho`, integraciones email/twilio | config y pruebas |
| `/api/search` | búsqueda global |

Lista exhaustiva de rutas = atributos `#[Route]` en `src/Infrastructure/Symfony/Controller/`.

---

## Portal cliente — `/api/acceso/{token}` — público (token secreto)

### `GET /api/acceso/{token}`

```json
// res 200 (forma resumida)
{
  "faseNegocio": "contratacion",
  "pasoActivo": "datos_cliente",
  "pasos": [{ "paso": "datos_cliente", "estado": "pendiente", "label": "…" }],
  "cliente": { "nombre": "…", "telefono": "…" },
  "honorariosAcordados": 500
}
// res 404
{ "message": "Enlace no válido." }
```

### OTP firma

```http
POST /api/acceso/{token}/firma/otp/enviar
→ { "telefonoMascara": "***123", "expiraEnSegundos": 600, "otpVerificado": false }

POST /api/acceso/{token}/firma/otp/verificar
{ "codigo": "123456" }
```

### Pago Stripe desde portal

```http
POST /api/acceso/{token}/iniciar-pago
→ { "checkoutUrl": "https://checkout.stripe.com/…" }
```

Otros: `completar-paso`, `datos-identidad`, subida docs/requerimientos (`multipart`), firmas PDF, logo despacho, `mercure-token`.

---

## Webhooks

### `POST /api/webhooks/stripe` — público + firma

- Header: `Stripe-Signature`
- Body: payload raw Stripe
- Evento esperado: `checkout.session.completed` (config dashboard)
- Res: **200** vacío si OK · **400** si firma/payload inválido
- Efecto: confirma pago → sync Holded según UseCase

No hay webhook Twilio/Holded entrante en v1.

---

## Errores (convención)

| HTTP | Cuándo | Body típico |
|------|--------|-------------|
| 400 | `InvalidArgumentException`, validación | `{ "message": "…" }` |
| 401 | JWT ausente/inválido | Lexik |
| 403 | Denegado (si voter) | Symfony |
| 404 | Recurso / token acceso | `{ "message": "…" }` |
| 422 | Cobro/negocio no aplicable | `{ "success": false, "error": "…" }` |
| 503 | Mercure no configurado | `{ "message": "Mercure no configurado." }` |

No hay envelope único `{ data, error }` en toda la API: mezclar `message` / `success` según endpoint. Al añadir endpoints, **copiar el estilo del controller del mismo dominio**.

---

## Reglas y límites

| Regla | Valor |
|-------|-------|
| JWT | Bearer · TTL **3600 s** |
| OTP | 6 dígitos · **10 min** · **5** intentos · sesión **30 min** |
| Upload | PHP **32M**/fichero · **64M** POST · máx. **50** ficheros |
| Holded outbound | timeout **15 s** |
| Canales notificación | solo `whatsapp` \| `email` |
| IDs | UUID 36 en path |
| Mock Holded | solo dev; header `key` = `HOLDED_MOCK_KEY` |
| Rate limit API | Login 20/5min · portal `/api/acceso` 120/min por IP (SimpleRateLimiter) |

Multipart: campos de archivo según UseCase (`archivo`, múltiples, etc.) — inspeccionar controller antes de inventar nombres.
