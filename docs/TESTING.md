# TESTING

> Definition of done → [PRD.md](PRD.md) / [AGENTS.md](../AGENTS.md) · Plan → [IMPLEMENTATION_PLAN.md](IMPLEMENTATION_PLAN.md)

## Qué test para qué

| Capa | Tipo | Herramienta | Ejemplos en repo |
|------|------|-------------|------------------|
| Domain enums/reglas puras | Unit | PHPUnit | `TipoRequerimientoMercurioTest` |
| Application Services/UseCases | Unit (mocks ports) | PHPUnit | notificaciones, vencimientos, dashboard KPIs, Holded sync, OTP validación |
| Infrastructure ApiClient / parsers | Unit/integración ligera | PHPUnit | `HoldedServiceTest`, MRZ parser |
| Messenger handlers | Unit | PHPUnit | `NotificarClienteHandlerTest` |
| Controllers HTTP | [PENDIENTE] pocos/ningún WebTestCase | — | Preferir UseCase bien testeado |
| Frontend componentes | [PENDIENTE] sin suite | — | Lint + prueba manual |
| E2E UI | Manual / futuro Playwright | [PENDIENTE] | Ver flujos abajo |

Ejecutar PHP:

```bash
docker compose exec php ./vendor/bin/phpunit
# o: docker compose exec php php bin/phpunit
```

Frontend: `cd frontend && npm run lint` (y `npm run build` si el cambio toca tipos/rutas).

## Flujos punta a punta (manual o futuro E2E)

| ID | Flujo | Pasos mínimos |
|----|-------|---------------|
| E2E-1 | Alta → portal contratación | Staff alta con WA/email → cliente abre token → identidad → OTP firmas → pago Stripe test o manual |
| E2E-2 | Cobro → Holded | Tras pago: factura/contacto en Holded (mock o real) · PDF descargable |
| E2E-3 | Docs → tramitación | Cliente sube docs → staff valida → avanzar → presentación → requerimiento → cliente responde → resolución |
| E2E-4 | Devoluciones | Staff devuelve paso/doc → cliente ve nota → reenvía |
| E2E-5 | Cancelar/reabrir | Cancelar deja solo lectura · reabrir restaura |

## Casos límite

- Cliente duplicado NIF/teléfono (con/sin `permitirDuplicado`).
- OTP expirado / 5º intento fallido.
- Token acceso inexistente → 404 portal.
- Stripe `checkout.session.completed` con firma inválida → 400.
- Holded timeout 15 s / 5xx → estado sync error, cobro local.
- Upload > 32M o > 50 ficheros.
- Expediente cancelado: mutaciones de fase bloqueadas.
- Canales: solo email, solo WA, ambos, ninguno.
- `HOLDED_ENV_PREFIX` no vacío: códigos prefijados.

## Casos de prueba (unitarios prioritarios)

| # | Caso | Esperado |
|---|------|----------|
| T1 | Calendario cuotas / payment status | Estados coherentes con cobros |
| T2 | Validación pasos contratación | No avanzar con paso pendiente |
| T3 | IGIC/exento Canarias | Totales sin IVA indebido |
| T4 | Router canales notificación | Elige WA/email según config |
| T5 | Webhook Stripe → marca pagado + side effects Holded | Idempotente si se repite |
| T6 | Vencimientos: no reenvía notificación duplicada | Unique BD + UseCase |

## Reglas

1. Nuevo UseCase de negocio → al menos 1 test feliz + 1 error.
2. No tests que peguen a Stripe/Twilio/Holded reales; mocks/fakes.
3. No asserts sobre HTML del frontend salvo E2E dedicado.
4. Fixtures mínimas; UUIDs explícitos.
5. Tests en español o inglés coherente con el fichero vecino.

## Cuándo se ejecutan

| Momento | Qué |
|---------|-----|
| Antes de commit de lógica backend | PHPUnit local (al menos tests tocados) |
| Antes de deploy prod | PHPUnit completo + lint/build frontend si hubo UI |
| CI | [PENDIENTE] automatizar |
| Tras migración | Smoke `/health` + login + 1 lectura expediente |
