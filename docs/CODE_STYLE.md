# CODE_STYLE

> UI tokens → [DESIGN_SYSTEM.md](DESIGN_SYSTEM.md) · Capas → [TRD.md](TRD.md) · Reglas Cursor: `.cursor/rules/`

## Principios

1. Hexagonal: Domain sin Symfony/Doctrine; Application sin Infrastructure; Controllers delgados.
2. Un cambio = un commit revisable; no mezclar feature + reformateo masivo.
3. No inventar APIs ni columnas: leer UseCase/ORM existentes.
4. Tras cambiar comportamiento documentado: actualizar el doc dueño (una sola fuente).
5. DRY/SOLID sin sobre-abstraer.

## Nombres

| Ámbito | Convención |
|--------|------------|
| PHP clases | PascalCase · UseCase `*UseCase` · Puerto `*Port` · Repo iface `*RepositoryInterface` |
| PHP métodos/vars | camelCase · `declare(strict_types=1)` siempre |
| Tablas/columnas | snake_case (ver DATABASE) |
| React componentes | PascalCase fichero = componente |
| Hooks | `use*` |
| Rutas URL | kebab/español plural (`/expedientes`, `/config/tramites`) |
| Tests | `*Test.php` espejo de namespace bajo `tests/` |

Idioma: dominio y UI en **español**; tipos/infra comunes pueden quedar en inglés (`Payment`, `Invoice`).

## Dónde va cada cosa

| Qué | Dónde |
|-----|-------|
| Regla de negocio | `Domain/` o Application Service/UseCase |
| Persistencia / HTTP externo | `Infrastructure/` |
| DTO request/response | `Application/DTO/` |
| Página React | `frontend/src/pages/` (≤~150 líneas) |
| Stub ruta | `frontend/src/routes/` (~10 líneas, sin JSX de UI) |
| UI dominio | `frontend/src/components/<dominio>/` |
| Primitivos | `frontend/src/components/ui/` (no reescribir base shadcn) |
| Cliente HTTP tipado | `frontend/src/api/` |

## PHP / Symfony

- PHP **≥8.4** en práctica (`composer.json`); readonly, enums, atributos.
- PSR-12 · mapeo Doctrine solo en `*Orm`.
- Validación en borde (DTO/controller); excepciones de dominio para invariantes.
- Voters: **hoy casi no hay** — no fingir matriz admin; añadir solo con necesidad real (SECURITY).
- Comandos: `docker compose exec php php bin/console …`

## TypeScript / React

- Strict · **prohibido `any`** · Prettier: semi, singleQuote, trailingComma all, printWidth 100, tabWidth 2.
- Arrow function components · datos servidor = TanStack Query · auth = Context.
- Router: `to`/`redirect` = URL real (`/expedientes`), no path de archivo `/_app/...`.
- Colores: tokens semánticos ([DESIGN_SYSTEM](DESIGN_SYSTEM.md)).

## Errores

- Backend: `InvalidArgumentException` → 400 `{ message }` · no tragar excepciones.
- Frontend: mostrar `error.message` de API; empty/error states en listados.
- No loguear secretos, OTP ni JWT.

## Formato

- PHP: PSR-12 (PHP-CS-Fixer no obligatorio en repo → [PENDIENTE] si se añade).
- Frontend: `npm run lint` + Prettier del proyecto.
- No reformatear ficheros no tocados.

## Commits (obligatorio)

[Conventional Commits](https://www.conventionalcommits.org/) en **inglés**:

```
feat(expedientes): add Holded sync after manual payment
fix(portal): reject expired OTP with clear message
docs(prd): clarify v1 scope
```

| Regla | Detalle |
|-------|---------|
| Types | `feat`, `fix`, `docs`, `refactor`, `test`, `chore`, `perf`, `ci` |
| Scope | Opcional: área (`expedientes`, `portal`, `holded`, `docs`) |
| Subject | Imperativo, ≤72 chars, sin punto final |
| Body | Obligatorio si el *por qué* no es obvio |
| Breaking | Footer `BREAKING CHANGE:` |
| Prohibido | Secretos en mensaje · commits basura `wip` en main sin contexto |

Un PR/cambio que toque esquema → migración en el mismo commit o el inmediatamente anterior de la serie.
