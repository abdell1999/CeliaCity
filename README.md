# CeliaCity

CMS multi-tenant open-source para crear guías turísticas y catálogos de patrimonio de municipios pequeños.

Nació en 2021–2022 como proyecto de fin de ciclo DAW (`v1-legacy`, 493 commits). En 2026 se remasterizó por completo en **v2** como proyecto público de referencia en **Laravel 12, PHP 8.4, DDD, PostgreSQL 17, Inertia.js 2, Vue 3, TypeScript y Tailwind CSS v4**, conservando intacto el historial original y los datos reales (saneados) de **Purullena (Granada)** y **Macael (Almería)**.

---

## Qué incluye v2

- **Multi-tenancy preparado para subdominios:** `TenantResolver` desacoplado con 3 modos configurables vía `TENANCY_MODE` (`subdomain`, `path` `/t/{tenant}`, `single`).
- **Guía interactiva con mapa:** Leaflet 1.9 empaquetado con Vite (sin CDNs), búsqueda tolerante a acentos, filtros por categoría y vista dividida escritorio / conmutador Lista–Mapa en móvil.
- **3 temas propios con claro/oscuro/sistema:** `editorial`, `patrimonio` y `atlas`, construidos con un único juego de tokens CSS (`--cc-*`, `color-scheme`, `light-dark()`) y arranque sin FOUC compatible con CSP estricta (`script-src 'self'`).
- **Panel `/admin` completo con RBAC por municipio:** dashboard, CRUD de lugares con editor **@awesomeeditor/ui-vue (Awesome Editor)** y selector de coordenadas en mapa, categorías, biblioteca multimedia, cola de moderación de comentarios, ajustes con previsualización de tema en vivo y gestión de miembros (`tenant_admin`, `editor`, `member`, `super_admin`).
- **Seguridad endurecida:** validación real de MIME + `getimagesize()`, conversión asíncrona a WebP con borrado de EXIF (`ProcessUploadedImageJob`), sanitización HTML en servidor (`symfony/html-sanitizer`), cabeceras de seguridad/CSP, *rate limiting* y cero PII en vistas públicas.
- **Datos demo reales sin datos personales:** Purullena (17 lugares, tema `patrimonio`) y Macael (31 lugares, tema `atlas`).

---

## Arquitectura

Monolito modular bajo `src/` (PSR-4 `CeliaCity\`) con `app/` como capa fina de integración con Laravel:

```mermaid
flowchart TB
    HTTP["HTTP / Inertia 2 / Vue 3"] --> App["app/ (Middleware, Controllers, Presenters)"]
    App --> Application["src/*/Application (Casos de uso y DTOs)"]
    Application --> Domain["src/*/Domain (Entidades, Value Objects, Puertos)"]
    Infra["src/*/Infrastructure (Eloquent, Flysystem, GD/WebP, Mail, Sanitizador)"] -. implementa .-> Domain
    Infra -. implementa .-> Application
    Tenancy["Tenancy (Subdomain / Path / Single Resolver)"] --> App
    Tenancy --> Infra
```

Las fronteras de capas se verifican automáticamente en CI con `Pest arch()`:
- `Domain` no importa nada de `Illuminate`, `Inertia`, `Laravel`, `Application` ni `Infrastructure`.
- `Application` no importa nada de `Infrastructure`.
- `declare(strict_types=1);` obligatorio en todo `src/`.

### Contextos (`src/`)
- `Shared` — Value Objects (`TenantId`, `EntityId`, `Slug`, `EmailAddress`, `Coordinates`), `Clock`, `IdGenerator`, `HtmlSanitizer`, `TransactionManager`.
- `Tenancy` — `Tenant`, `TenantSettings` (JSONB tipado), `TenantContext` (`scoped`), `TenantScope`, `BelongsToTenant`, resolutores.
- `Identity` — `TenantRole`, `TenantMembership`, `MemberSummary`, gestión de miembros por tenant.
- `Catalog` — `Category`, `Place`, máquina de estados `PlaceStatus`, CRUD y consultas aisladas.
- `Media` — `MediaAsset`, `SecureImageUploader`, `ProcessUploadedImageJob` (WebP + miniatura + strip EXIF).
- `Community` — `Comment`, `Rating (1..5)`, `ModerationStatus`, `CommentAuthor` sin PII, reglas anti-IDOR.
- `Contact` — `ContactMessage`, protección anti-CRLF, correo en texto plano al `contactEmail` del municipio con `replyTo`.

---

## Arranque rápido con Docker

No necesitas PHP ni Composer instalados en tu equipo (solo Docker y Node 22+ si compilas assets en local):

```bash
cp .env.example .env
docker compose up -d
docker compose exec app composer install
docker compose exec app php artisan key:generate
docker compose exec app php artisan storage:link
docker compose exec app php artisan migrate:fresh --seed
npm ci && npm run build
```

> Si quieres usar PostgreSQL para tests en local, crea la base `celiacity_test`:
> ```bash
> docker compose exec postgres psql -U celiacity -c "CREATE DATABASE celiacity_test;"
> ```

### URLs locales (modo `TENANCY_MODE=path`)
- Plataforma: `http://localhost:8080`
- Purullena (`patrimonio`): `http://localhost:8080/t/purullena`
- Guía de Purullena: `http://localhost:8080/t/purullena/guia`
- Macael (`atlas`): `http://localhost:8080/t/macael`
- Guía de Macael: `http://localhost:8080/t/macael/guia`
- Mailpit (correos de contacto locales): `http://localhost:8025`

### Cuentas demo locales (`DemoUsersSeeder`)
Contraseña por defecto en desarrollo local: `ChangeMe123!` (configurable mediante `DEMO_USER_PASSWORD` en `.env`).

| Correo | Rol |
|---|---|
| `superadmin@celiacity.example` | SuperAdmin (acceso a todos los municipios) |
| `admin@purullena.example` | `tenant_admin` en Purullena |
| `admin@macael.example` | `tenant_admin` en Macael |
| `editor@macael.example` | `editor` en Macael (sin acceso a ajustes/miembros) |
| `visitor@celiacity.example` | `member` (puede comentar) |

---

## Verificación y calidad

```bash
# Backend: Laravel Pint + PHPStan (Larastan nivel 8) + Pest (Unit, Feature, Arch)
make ci

# Frontend: vue-tsc + Vitest + Vite build
npm run typecheck
npm test
npm run build
```

Resultados verificados en `feat/v2-modernization`:
- **Laravel Pint:** `PASS` (208 archivos)
- **PHPStan / Larastan nivel 8:** `0 errores`, `0 @phpstan-ignore` (147 archivos analizados)
- **Pest:** **305 tests pasados** (1,761 assertions, 5 reglas de arquitectura, 0 saltados)
- **Vitest:** **9 tests pasados**
- **Bundle CSS de producción:** `53.22 kB` (`10.64 kB` gzip) — cero jQuery, cero Bootstrap, cero CDNs externos

---

## `v1-legacy` vs. `v2`

| Métrica / Área | `v1-legacy` (2022) | `v2` (2026) |
|---|---|---|
| Stack | Laravel 9, PHP 8.1, MySQL 5.7, jQuery + Bootstrap + Tailwind 2 doble | Laravel 12, PHP 8.4, PostgreSQL 17, Redis 7, Inertia 2, Vue 3.5, Tailwind v4 |
| Activos en `public/` | ~106 MB (`public/uploads/` versionado) | `public/uploads/` eliminado; CSS `53.22 kB` (`10.64 kB` gzip) |
| Multi-tenancy | 1 pueblo, IDs mágicos (`Option::find(18)`) | `tenant_id` + `TenantResolver` (`subdomain` / `path` / `single`) |
| Seguridad | Fuga de `User::all()`, IDOR, uploads sin validar, XSS por `innerHTML`, `/clear-cache` público | Proyecciones sin PII, RBAC + Ownership, `finfo`/WebP/EXIF, `HtmlSanitizer`, CSP estricta |
| Tests / CI | 0 tests reales | 305 Pest + 9 Vitest + Pint + PHPStan lvl 8 + GitHub Actions |

---

## Documentación técnica (ADRs)

- [001 — Monolito modular DDD](docs/architecture/001-modular-monolith-ddd.md)
- [002 — Multi-tenancy con esquema compartido](docs/architecture/002-shared-schema-multitenancy.md)
- [003 — Inertia.js 2 + Vue 3 frente a SPA separada](docs/architecture/003-inertia-vue-over-separate-spa.md)
- [004 — Auditoría de `v1-legacy` y limitaciones conocidas](docs/architecture/004-v1-legacy-audit.md)
- [CONTRIBUTING.md](CONTRIBUTING.md) · [SECURITY.md](SECURITY.md) · [CHANGELOG.md](CHANGELOG.md)

## Licencia

Distribuido bajo licencia [MIT](LICENSE). El código original de 2021–2022 permanece intacto en el tag `v1-legacy`.

## Public Read-Only REST API (v1)

The same `src/*/Application` use cases that power the Inertia/Vue web app also expose a rate-limited (`60 req/min`), tenant-isolated, locale-aware JSON API:

| Method | Endpoint | Description |
| --- | --- | --- |
| `GET` | `/api/v1/openapi.json` | OpenAPI 3.1.0 specification |
| `GET` | `/api/v1/tenants` | Active municipalities and supported locales (no PII) |
| `GET` | `/api/v1/tenants/{tenant}/categories?locale=es|en|ar` | Localized categories |
| `GET` | `/api/v1/tenants/{tenant}/places?locale=&category=&featured=&q=&page=&per_page=` | Paginated published places |
| `GET` | `/api/v1/tenants/{tenant}/places/{slug}?locale=es|en|ar` | Published place detail, media, categories, and SVG QR URL |
