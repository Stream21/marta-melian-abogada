# AGENTS.md — Bufete App

Producto web para despachos que automatiza el ciclo expediente (captación → contratación → docs → tramitación → resolución) con portal cliente por enlace. Instancia actual: Bufete Melián (extranjería/Mercurio). Stack: Symfony 7 hexagonal + React 18 + PostgreSQL 16 + Docker.

## Qué leer según la tarea

| Tarea | Leer primero |
|-------|----------------|
| Alcance / ¿se puede hacer? | `docs/PRD.md` → `docs/DECISIONS.md` |
| Pantallas / roles / rutas | `docs/APP_FLOW.md` |
| UI / colores / componentes | `docs/DESIGN_SYSTEM.md` + skill `.cursor/skills/tailwind-design-system/` |
| Arquitectura / fallos de servicios | `docs/TRD.md` |
| Esquema / migraciones | `docs/DATABASE.md` |
| Endpoints | `docs/API.md` |
| Auth / PII / secretos | `docs/SECURITY.md` |
| Estilo código / commits | `docs/CODE_STYLE.md` |
| Orden de trabajo | `docs/IMPLEMENTATION_PLAN.md` + `docs/PROGRESS.md` |
| Tests | `docs/TESTING.md` |
| Deploy / env | `docs/DEPLOYMENT.md` |
| Docker WSL | `.cursor/rules/docker-wsl.mdc` |
| Memoria Cursor (claude-mem) | `docs/guides/CLAUDE_MEM.md` |

Un dato vive en un solo doc; si falta, marcar `[PENDIENTE]` — no inventar.

## Cómo se trabaja

1. Leer el doc de la tabla anterior antes de editar.
2. Cambios pequeños, alineados al plan/fases.
3. Misma PR: código + migración (si hay) + docs afectados.
4. Commits: Conventional Commits en inglés (`docs/CODE_STYLE.md`).
5. Cerrar sesión con ritual de `docs/PROGRESS.md`.

## Siempre

- Respetar hexagonal y Dependency Rule.
- Tokens Tailwind semánticos; sin hex en UI app (salvo PDF/membrete).
- Tests PHPUnit en UseCases nuevos (feliz + error).
- `docker compose` v2 (no Compose v1).
- Preguntar antes de multi-tenant, eIDAS, app nativa, o trámites no extranjería.

## Nunca

- Inventar métricas, TTL o costes no documentados.
- Commitear `.env`, PEM JWT, ni secretos.
- Usar SMS Twilio para avisos (solo OTP).
- Implementar ámbitos no extranjería sin OK clienta (ADR-011).
- `git clean -fd` en VPS / force push a main sin petición explícita.
- Duplicar la misma cifra en dos docs (enlazar).

## Preguntar antes de

- Borrar o fusionar `docs/guides/*` o diagramas.
- Cambiar forma de auth del portal o TTL del `access_token`.
- Añadir proveedor (S3, otro mailer, analytics concreto).
- Ampliar roles (`ROLE_ADMIN` matriz real).
- Limpieza destructiva de BD prod.

## Comandos

```bash
# Dev
cp .env.example .env          # una vez
bash scripts/docker-up.sh     # o: docker compose up -d
docker compose --profile frontend up -d   # si aplica
docker compose exec php composer install
docker compose exec php php bin/console doctrine:migrations:migrate --no-interaction
curl -s http://localhost:8080/health

# Calidad
docker compose exec php ./vendor/bin/phpunit
cd frontend && npm run lint && npm run build

# Prod (tras git push)
bash scripts/remote-deploy-staging.sh
# o en VPS: git pull && bash scripts/deploy-staging.sh
```

PHP console siempre vía `docker compose exec php …`.

## Qué significa “terminado”

1. Comportamiento cumple la spec del doc dueño (PRD/API/…).
2. Tests relevantes en verde (PHPUnit; lint/build si hubo UI).
3. Migración incluida si cambió el esquema.
4. UI conforme a DESIGN_SYSTEM si hubo frontend.
5. Commit(s) Conventional Commits EN.
6. Docs actualizados si el cambio los afecta.
7. Nada de secretos en el diff.
