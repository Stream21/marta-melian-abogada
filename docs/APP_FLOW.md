# APP_FLOW — Flujos y pantallas

> Producto → [PRD.md](PRD.md) · API → [API.md](API.md) · UI tokens → [DESIGN_SYSTEM.md](DESIGN_SYSTEM.md)

## Roles y acceso

| Rol | Entrada | Guard |
|-----|---------|--------|
| Staff | `/login` → JWT en cliente | Layout `/_app/*` redirige a `/login` si no hay sesión |
| Cliente | `/acceso/{token}` | Token de expediente; sin cuenta |
| Público pago | `/payment/success`, `/payment/cancel` | Vuelven al portal con `token` en query |

`/agenda` existe como ruta pero **redirige a `/expedientes`** (no hay pantalla agenda activa).

---

## Flujo staff (camino feliz)

1. Login → `/dashboard` (o `/expedientes` tras login según redirect).
2. (Opcional) Alta cliente `/clientes/nuevo` o búsqueda en alta de expediente.
3. `/expedientes/nuevo` — elige/crea cliente, trámite/servicio, honorarios, método/plan de pago, canales aviso → crea expediente + envía enlace portal.
4. `/expedientes/{id}` pestaña **Contratación** — revisa identidad/firmas/pago; valida o devuelve paso con nota/motivos.
5. **Cobro confirmado → sync Holded** (contacto + factura + registro pago) desde facturación del expediente / cobro manual o webhook Stripe.
6. Avanza a **Documentación** — checklist (baseline obligatorio + solicitados) + **documentos disponibles** para solicitar a demanda; valida/devuelve/asigna; puede dejar de solicitar/eliminar no obligatorios; avanza a tramitación cuando todo el checklist está validado.
7. **Tramitación** — presenta, seguimiento Mercurio, crea requerimientos; cliente actúa en portal; presenta respuesta; avanza a resolución.
8. **Resolución** — registra outcome / notificación final; archiva o deja cerrado según estado.
9. Paralelo: `/facturacion`, `/gastos`, config `/config/*`, búsqueda global → ficha cliente/expediente.

### Alternativas staff

| Situación | Camino |
|-----------|--------|
| Cliente duplicado (NIF/tel) | Error en alta; reutilizar ficha existente |
| Devolver paso contratación / doc | Estado vuelve a pendiente cliente + nota; aviso según canales |
| Pago manual (no Stripe) | Staff registra cobro → Holded |
| Pago Stripe fallido/cancel | Cliente en `/payment/cancel` → vuelve a `/acceso/{token}` |
| Cancelar expediente | `POST .../cancelar` → fases en solo lectura hasta reabrir |
| Reabrir | `POST .../reabrir` → vuelve operativo |
| Holded caído | Cobro local puede quedar; sync pendiente (ver TRD) |
| Sin docs activos | Empty en checklist — solicitar desde disponibles o añadir manual / revisar plantilla (`activo por defecto`) |
| Doc situacional | Solicitar desde documentos disponibles del servicio/trámite; dejar de solicitar si fue error (borra adjuntos tras aviso) |

---

## Flujo cliente (portal)

1. Abre enlace → `/acceso/{token}` (Mercure + poll ~8 s en fases activas).
2. **Contratación:** Identidad/OCR → Firmas (OTP SMS) → Pago (Stripe Checkout o instrucciones).
3. Tras cada paso: estado `realizado_cliente` → UI “esperando abogado” hasta validación.
4. **Documentación:** sube archivos pedidos; ve devoluciones.
5. **Tramitación:** solo si hay requerimiento con acción cliente (campos/docs); si no, mensaje de espera.
6. **Resolución:** vista informativa del resultado cuando la fase lo permite.

### Alternativas cliente

| Situación | Camino |
|-----------|--------|
| Token inválido/expirado | “Enlace no válido… Contacte con su abogado.” |
| OTP incorrecto/caducado | Reenviar OTP; no avanza firma |
| Stripe cancel | `/payment/cancel` → enlace de vuelta al portal |
| Stripe OK | `/payment/success` → confirmación y vuelta a `/acceso/{token}` |
| Fase no portalizable | “Este expediente no está disponible en el portal…” |
| Sin requerimientos pendientes | Empty: no hay acción; espera despacho/Mercurio |

---

## Mapa de rutas (URL real)

| URL | Quién | Pantalla |
|-----|-------|----------|
| `/login` | Público→staff | Login |
| `/dashboard` | Staff | KPIs, vencimientos, actividad |
| `/expedientes` | Staff | Listado + filtros |
| `/expedientes/nuevo` | Staff | Alta |
| `/expedientes/{id}` | Staff | Detalle (fases, escritos, facturación, notas, archivo) · query `hito`, `documento` |
| `/clientes`, `/nuevo`, `/{id}` | Staff | Listado / alta / ficha |
| `/facturacion` | Staff | Cobros globales |
| `/gastos`, `/nuevo`, `/{id}` | Staff | Gastos + factura adjunta |
| `/config/servicios`… | Staff | Catálogo servicios |
| `/config/tramites`… | Staff | Catálogo trámites + configuración |
| `/config/despacho` | Staff | Branding/datos despacho |
| `/acceso/{token}` | Cliente | Portal por fase |
| `/payment/success\|cancel` | Cliente | Retorno Stripe |

---

## Estados vacíos y error (UI)

| Pantalla | Vacío | Error |
|----------|-------|-------|
| Dashboard | “No hay expedientes activos” / “No hay vencimientos urgentes…” / “No hay notificaciones pendientes” | “No se pudo cargar el dashboard…” |
| Expedientes | “No hay expedientes que coincidan con los filtros.” | Mensaje API |
| Cobros / gastos | Sin filas según filtros | Mensaje API |
| Portal | Espera abogado / sin reqs | Enlace inválido |
| Login | — | Credenciales inválidas (mensaje en formulario) |
| Sesión staff caducada | — | Redirect `/login` |

---

## Avisos al usuario

| Evento | Canal típico | Quién lo dispara |
|--------|--------------|------------------|
| Alta / reenvío enlace portal | Email y/o WhatsApp (canales del expediente) | Staff / sistema |
| Devolución paso o documento | Mismos canales | Staff al devolver |
| OTP firma | SMS (Twilio) | Cliente pide envío |
| Enlace pago Stripe | Email/WhatsApp + redirect Checkout | Cliente inicia pago / staff |
| Notificaciones in-app staff | Panel topbar + dashboard | Eventos de expediente |

Detalle de endpoints y auth → [API.md](API.md).
