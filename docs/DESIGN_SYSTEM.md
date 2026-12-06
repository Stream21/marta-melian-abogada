# DESIGN_SYSTEM — UI

> Flujos → [APP_FLOW.md](APP_FLOW.md) · Código vivo: `frontend/src/index.css`, skill `.cursor/skills/tailwind-design-system/`

## Colores (tokens semánticos)

Fuente: variables HSL en `:root` / `.dark` → Tailwind `hsl(var(--*))`.

| Token | HSL `:root` (aprox.) | Uso |
|-------|----------------------|-----|
| `primary` | `224 64% 33%` (navy ≈ `#1e3a8a`) | Marca, sidebar, CTAs, focus |
| `primary-foreground` | `210 40% 98%` | Texto sobre primary |
| `background` / `foreground` | blanco / near-black | Página y texto |
| `muted` / `muted-foreground` | gris claro / gris | Fondos suaves, texto secundario |
| `card` / `border` / `input` | blanco / gris borde | Superficies y bordes |
| `destructive` | `0 84% 60%` | Errores, acciones peligrosas |
| `ring` | = primary | Anillo de foco |

**Estados categóricos** (badges/urgencias, no vars): `emerald-*` success, `amber-*` warning, `blue-*` info, `red-*` urgencia; errores de form → `destructive`.

**Prohibido** en UI app: hex sueltos (`bg-[#1e3a8a]`), `gray-*`/`slate-*` para texto/fondo de app. Usar tokens o clases `.panel*`.

**Excepción:** previews PDF/membrete/escrito (`.escrito-*`, `.membrete-*`) pueden usar hex de impresión (`#2c3e6b`, etc.) para fidelidad documental.

Integraciones con color propio (Holded, Stripe, WhatsApp): override puntual en `className` del `Button`.

## Tipografía

- Familia: **Plus Jakarta Sans** (`font-sans`).
- Página: `.page-title` = `text-2xl font-semibold`; `.page-subtitle` = `text-sm text-muted-foreground`.
- Sección/tabla: `.section-label` = `11px` bold uppercase tracking-widest.
- Inputs móviles: `.input-field` usa `text-base` en móvil (≥16px) para evitar zoom iOS; `md:text-sm` en desktop.

## Espaciado y radios

| Token / patrón | Valor |
|----------------|--------|
| `--radius` | `0.5rem` (base shadcn) |
| Paneles | `.panel` → `rounded-xl` + `border` + `shadow-sm` |
| Inputs | `.input-field` → `rounded-lg`, padding `px-3 py-2` |
| Toolbar tablas | `.table-toolbar` → `p-5` + `gap-3` |
| Headers panel | `.panel-header` → `p-6` + `gap-3` |
| Page shell | Contenido en `PageShell` / padding de layout existente — no inventar grids nuevos |

Escala de gaps habitual: `gap-3` (12px), `gap-6` (24px), secciones `space-y-8`.

## Componentes y reglas

| Pieza | Dónde | Reglas |
|-------|-------|--------|
| `Button` | `ui/button.tsx` | variants: `default\|destructive\|outline\|secondary\|ghost\|link`; sizes: `default\|sm\|lg\|icon`. No `<button>` crudo con utilidades largas. |
| `Badge` | `ui/badge.tsx` | variants: `default\|secondary\|destructive\|outline\|success\|warning\|info`. **No** pintar con `className` de color. |
| `Input` / Label / Dialog / Tabs / Table / Card / Tooltip / Breadcrumb | `ui/` | Primitivos shadcn: no reescribir estilos base; extender variantes sí. |
| `TelefonoInput`, `data-table` | `ui/` | Preferir sobre inputs ad hoc. |
| Layout | `layout/Sidebar`, `Topbar`, `PageHeader`, `PageShell` | Sidebar `bg-primary`; links inactivos `text-primary-foreground/70`. |
| Dominio | `components/<dominio>/` | Expedientes, portal, config, etc. |
| Clases CSS | `.panel`, `.panel-header`, `.panel-header-icon`, `.panel-title`, `.panel-footer`, `.link-brand`, `.page-title`, `.page-subtitle`, `.section-label`, `.input-field`, `.table-toolbar` | Obligatorio frente a cadenas de utilidades equivalentes. |

Jerarquía: `routes/` stub → `pages/` (≤~150 líneas) → `components/<dominio>/` → `ui/`.

## Movimiento

| Animación | Clase / keyframe | Uso |
|-----------|------------------|-----|
| Upload | `.upload-progress-indeterminate` | Barra indeterminada ~1.4s |
| Scroll hint | `motion-safe:animate-scroll-hint-pulse` | Portal |
| Captura DNI | `motion-safe:animate-captura-*` | Shutter/CTA cámara |
| Fetch suave | `opacity-70` mientras `isFetching` | Dashboard y listados |

Respetar `prefers-reduced-motion: reduce` (ya desactiva las `motion-safe:*`). No añadir animaciones decorativas nuevas sin necesidad de feedback.

## Accesibilidad

- Foco visible: `focus-visible:ring-2 focus-visible:ring-ring` (Button/Badge); inputs → `focus:ring-ring` / `.input-field`.
- Contraste: texto sobre `primary` → siempre `primary-foreground`.
- No depender solo del color en estados (Badge + texto de label).
- Portal: `html.portal-focus-lock` bloquea scroll de fondo en modos focus.
- Iconos Lucide: botones icon-only deben tener `aria-label` o texto accesible.
- [PENDIENTE] Auditoría WCAG formal / checklist automatizado no hay en el repo.

## Dark mode

Variables `.dark` definidas; la app staff/portal opera en light por defecto. No forzar dark en features nuevas salvo requisito explícito.
