# CeliaCity v2 — Especificación de Arquitectura y Modernización

**Fecha:** 2026-12-27  
**Estado:** Pendiente de revisión del autor  
**Rama objetivo:** `feat/v2-modernization` (estado original preservado en el tag `v1-legacy`)  
**Objetivo:** Transformar CeliaCity en un proyecto público open-source de referencia en Laravel moderno, aplicando DDD, arquitectura hexagonal pragmática, principios SOLID, multi-tenancy preparado para subdominios, seguridad endurecida, accesibilidad WCAG 2.2 AA y documentación técnica honesta alineada con `abdell.dev`.

---

## 1. Contexto y objetivos

CeliaCity nació como proyecto de fin de ciclo DAW (noviembre 2021 – junio 2022, 493 commits) para crear guías web de puntos de interés municipales (con datos de Purullena y Macael).

### Qué se conserva
- La idea de producto: CMS para guías turísticas y patrimonio de municipios pequeños (lugares con mapa, categorías, galería multimedia, comentarios moderables, contacto y selección de tema visual).
- Los datos históricos y geográficos reales de **Purullena (Granada)** y **Macael (Almería)** como dos *tenants* de demostración (limpiados, sin texto de relleno ni datos personales reales).
- El historial íntegro de 493 commits y la autoría original de los compañeros en el tag `v1-legacy`.

### Problemas críticos de v1 que v2 resuelve
1. Fuga de PII sin autenticación (`/fetch-comments` y `/fetch-comment/{id}` devolvían `User::all()`).
2. Autorización rota / IDOR en comentarios y perfiles; contraseñas en texto plano en `UserController::store()`; `rol` en `$fillable`.
3. Subida de archivos sin validar en `public/uploads/` (sin whitelist MIME ni límite de tamaño).
4. XSS almacenado por inyección de HTML sin escapar desde jQuery.
5. Rutas públicas de Artisan (`/clear-cache`, `/route-cache`, `/config-cache`, `/view-clear`).
6. `ContactController::send()` enviaba el mensaje al correo del visitante en vez de al del administrador.
7. `AppServiceProvider::boot()` ejecutaba 11 consultas sin guardia en cada arranque (incluso en migraciones).
8. IDs mágicos en controladores (`Option::find(18)`, `Categorie::find(4)`) y en `options.js` por posición de array.
9. Migraciones sin claves foráneas ni índices; coordenadas guardadas como `string`; `comments.text` limitado a 255 caracteres.
10. Frontend duplicado (Tailwind 2.0.2 y 2.2.9 a la vez, Bootstrap doble, jQuery duplicado, CKEditor 4 EOL, tiles HTTP, plantillas incompletas).
11. `public/uploads/` versionado (~106 MB totales en `public/`), `composer.lock` ignorado pese a ser copiado en `Dockerfile`, y `Makefile` con rutas rotas.
12. Ausencia de tests reales y de CI.

---

## 2. Stack técnico

| Capa | Elección | Justificación |
|---|---|---|
| Backend | **Laravel 12** / **PHP 8.4** | Enums nativos, clases `readonly`, DTOs tipados, ecosystem activo |
| Frontend | **Inertia.js 2 + Vue 3 + TypeScript + Tailwind CSS v4** | SSR para SEO municipal, contratos tipados, alineado con el portafolio del autor, sin jQuery ni Bootstrap |
| Base de datos | **PostgreSQL 17** | Claves foráneas reales, JSONB para ajustes tipados, índices compuestos, preparación para PostGIS futuro |
| Caché / Colas | **Redis** (driver `sync`/`array` permitido en tests unitarios) | Procesado asíncrono de imágenes y caché de ajustes por tenant |
| Mapas | **Leaflet 1.9** con tiles HTTPS configurables por `.env` | Ligero, sin claves de API obligatorias ni contenido mixto |
| Editor de texto | **TipTap** + sanitización HTML en servidor (`symfony/html-sanitizer`) | Sustituye a CKEditor 4 EOL y bloquea XSS almacenado |
| Procesado de media | **Intervention Image 3** (driver GD/Imagick) en Queue Job | Conversión a WebP, generación de miniatura, eliminación de EXIF y validación real de MIME |
| Infraestructura local | **Docker Compose** (PHP-FPM 8.4, Nginx, PostgreSQL 17, Redis, Node/Vite, Mailpit) | Arranque reproducible en un solo comando sin requerir PHP en el host |
| Calidad y CI | **Pest** (unit, feature, arch), **PHPStan/Larastan (nivel 8)**, **Laravel Pint**, **Vitest**, **Playwright**, **GitHub Actions** | Verificación automática en cada PR/push |

### Requisitos no incluidos en v2 (YAGNI)
- No se implementa microservicios ni event sourcing completo.
- No se implementa base de datos separada por tenant (se documenta la decisión en ADR-002).
- No se implementa API REST pública separada ni app móvil (los casos de uso quedan preparados para añadirla en v3 sin duplicar lógica).
- No se implementa facturación, suscripciones ni onboarding público self-service de nuevos municipios en esta primera fase (los tenants se crean mediante CLI/seeder y panel SuperAdmin).

---

## 3. Arquitectura: Monolito modular DDD + Hexagonal pragmático

El código de negocio vive en `src/` bajo el namespace PSR-4 `CeliaCity\`. El directorio `app/` queda reducido a *glue* mínimo del framework (bootstrap, Service Providers, consola y manejo de excepciones HTTP).

```text
src/
├── Shared/
│   ├── Domain/          # ValueObjects (TenantId, EntityId, Slug, Coordinates, EmailAddress, NonEmptyString), DomainEvent, AggregateRoot, DomainException
│   ├── Application/     # Puertos transversales (Clock, TransactionManager, EventDispatcher, HtmlSanitizer)
│   └── Infrastructure/  # Adaptadores Laravel (SystemClock, DatabaseTransactionManager, LaravelEventDispatcher, SymfonyHtmlSanitizer)
├── Tenancy/
│   ├── Domain/          # Tenant, TenantSettings (VO), TenantStatus, ThemeKey, TenantSlug, TenantRepository
│   ├── Application/     # ResolveTenant, CreateTenant, UpdateTenantSettings, GetTenantOverview
│   └── Infrastructure/  # SubdomainTenantResolver, PathTenantResolver, SingleTenantResolver, TenantContext (scoped), ResolveTenantMiddleware, EloquentTenantRepository
├── Catalog/
│   ├── Domain/          # Place (Aggregate), Category, PlaceStatus, PlaceRepository, CategoryRepository
│   ├── Application/     # CreatePlace, UpdatePlace, ChangePlaceStatus, DeletePlace, GetPlaceBySlug, ListPlaces, ListCategories, CreateCategory, UpdateCategory, DeleteCategory
│   └── Infrastructure/  # Modelos Eloquent con TenantScope, repositorios, Policies, Controladores Inertia
├── Media/
│   ├── Domain/          # MediaAsset, MediaKind, StoragePath, AllowedMediaPolicy, MediaRepository
│   ├── Application/     # UploadMedia, AttachMediaToPlace, DetachMediaFromPlace, ReorderPlaceMedia, DeleteMedia
│   └── Infrastructure/  # ProcessUploadedImageJob, FlysystemMediaStorage, ValidateUploadedFile, Controladores
├── Community/
│   ├── Domain/          # Comment, Rating (1..5), ModerationStatus (Pending/Approved/Rejected), CommentRepository
│   ├── Application/     # PostComment, UpdateOwnComment, DeleteComment, ModerateComment, ListCommentsForPlace, ListModerationQueue
│   └── Infrastructure/  # Eloquent repo, rate limiting, Policies, Controladores
├── Identity/
│   ├── Domain/          # User, TenantMembership, TenantRole (TenantAdmin, Editor, Member), UserRepository, MembershipRepository
│   ├── Application/     # RegisterMember, UpdateProfile, InviteTenantMember, ChangeMemberRole, RemoveTenantMember
│   └── Infrastructure/  # Auth (sesiones seguras, argon2id/bcrypt), Policies, Controladores
└── Contact/
    ├── Domain/          # ContactMessage, ContactMessageRepository
    ├── Application/     # SendContactMessage
    └── Infrastructure/  # LaravelMailerAdapter, Eloquent repo, rate limiting, Controlador
```

### Reglas arquitectónicas verificadas con `Pest arch()`
1. `*\Domain\*` no puede depender de `Illuminate\*`, `Inertia\*`, `Laravel\*`, ni de `*\Application\*` o `*\Infrastructure\*`.
2. `*\Application\*` solo puede depender de `Domain` y de sus propios DTOs/puertos; no puede depender de `Infrastructure` ni de fachadas HTTP (`Request`, `Response`, `Auth` directo).
3. Ningún controlador de `Infrastructure` consulta directamente `DB::table()` ni `Model::all()`.
4. Ninguna mutación de estado se realiza sin autorización explícita (Laravel Policy vinculada al `TenantContext`).

---

## 4. Estrategia Multi-Tenant (preparada para subdominios)

Se adopta **base de datos compartida con columna `tenant_id` obligatoria** (*shared schema*).

### Puerto y adaptadores de resolución
Interfaz `CeliaCity\Tenancy\Domain\TenantResolver`:
- `resolve(TenantResolutionInput $input): ?Tenant`

Adaptadores seleccionables vía `TENANCY_MODE` en `.env`:
- `subdomain`: extrae el primer segmento del host (`macael.celiacity.xx`) y rechaza subdominios reservados (`www`, `app`, `admin`, `api`, `assets`, `cdn`, `mail`). Soporta dominio personalizado exacto (`tenants.custom_domain`) cuando coincida el host completo.
- `path`: resuelve por el prefijo de ruta `/t/{tenant}/...` para desarrollo local sin tocar DNS ni `/etc/hosts`, y para demos bajo un único dominio.
- `single`: resuelve siempre el tenant marcado en `TENANCY_DEFAULT_SLUG` para quien auto-aloje CeliaCity en un único ayuntamiento.

La raíz sin tenant en modos `subdomain` y `path` muestra una **landing de plataforma** que explica el proyecto y enlaza a los municipios activos (`purullena`, `macael`).

### Defensa en profundidad contra fugas entre tenants
1. **`TenantContext` como *scoped binding*** en el contenedor de Laravel (se reinicia en cada petición; apto para Swoole/Octane y colas).
2. **Scoping explícito en repositorios**: todos los métodos reciben `TenantId` o consultan `TenantContext` obligatorio; además, los modelos Eloquent de dominio con `tenant_id` aplican un `GlobalScope` como red de seguridad.
3. **Restricciones en base de datos**: `UNIQUE (tenant_id, slug)` en `places` y `categories`, e índices compuestos encabezados por `tenant_id`.
4. **Autorización en Policies**: toda Policy verifica `$model->tenant_id === $tenantContext->id()`. Si no coincide, la respuesta es `404` (evita enumeración de recursos de otros tenants).
5. **Jobs en cola**: cada job serializa `tenantId` de forma explícita y restaura/limpia `TenantContext` en `try/finally`.
6. **Tests de aislamiento obligatorios**: pruebas automatizadas intentan leer, crear, modificar, comentar, subir media y borrar datos del tenant B desde el contexto del tenant A.

---

## 5. Modelo de datos (PostgreSQL 17)

Todas las entidades principales usan **UUID v7** como clave primaria (ordenables temporalmente y sin exponer volumen secuencial).

### `tenants`
- `id` uuid PK
- `slug` varchar(64) UNIQUE NOT NULL
- `custom_domain` varchar(255) UNIQUE NULL
- `name` varchar(120) NOT NULL
- `tagline` varchar(255) NULL
- `status` varchar(20) NOT NULL DEFAULT `'active'` (`active`, `suspended`, `archived`)
- `theme` varchar(24) NOT NULL DEFAULT `'editorial'` (`editorial`, `patrimonio`, `atlas`)
- `settings` jsonb NOT NULL (validado por `TenantSettings` VO: `shortDescription`, `longDescription`, `history`, `contactEmail`, `mapCenterLat`, `mapCenterLng`, `mapZoom`, `commentModeration`, `seoTitle`, `seoDescription`, `ownerName`, `logoPath`, `faviconPath`, `coverPath`, `secondaryCoverPath`, `featuredPlaceIds`)
- `timestamps`

### `users`
- `id` uuid PK
- `name` varchar(120) NOT NULL
- `email` varchar(255) UNIQUE NOT NULL
- `password` varchar(255) NOT NULL (argon2id/bcrypt)
- `avatar_path` varchar(512) NULL
- `is_super_admin` boolean NOT NULL DEFAULT `false`
- `email_verified_at` timestamp NULL
- `remember_token` varchar(100) NULL
- `timestamps`

### `tenant_memberships`
- `tenant_id` uuid FK → `tenants.id` ON DELETE CASCADE
- `user_id` uuid FK → `users.id` ON DELETE CASCADE
- `role` varchar(24) NOT NULL (`tenant_admin`, `editor`, `member`)
- `timestamps`
- PK compuesta `(tenant_id, user_id)`

### `categories`
- `id` uuid PK
- `tenant_id` uuid FK → `tenants.id` ON DELETE CASCADE
- `slug` varchar(120) NOT NULL
- `name` varchar(120) NOT NULL
- `icon` varchar(64) NULL
- `sort_order` integer NOT NULL DEFAULT `0`
- `timestamps`
- UNIQUE `(tenant_id, slug)`

### `places`
- `id` uuid PK
- `tenant_id` uuid FK → `tenants.id` ON DELETE CASCADE
- `slug` varchar(160) NOT NULL
- `name` varchar(180) NOT NULL
- `summary` varchar(320) NOT NULL
- `description_html` text NOT NULL (sanitizado en servidor)
- `latitude` decimal(10,7) NOT NULL
- `longitude` decimal(10,7) NOT NULL
- `phone` varchar(32) NULL
- `address` varchar(255) NULL
- `website` varchar(512) NULL
- `is_featured` boolean NOT NULL DEFAULT `false`
- `status` varchar(24) NOT NULL DEFAULT `'draft'` (`draft`, `published`, `archived`)
- `sort_order` integer NOT NULL DEFAULT `0`
- `timestamps`
- UNIQUE `(tenant_id, slug)`
- INDEX `(tenant_id, status, is_featured, sort_order)`

### `category_place`
- `category_id` uuid FK → `categories.id` ON DELETE CASCADE
- `place_id` uuid FK → `places.id` ON DELETE CASCADE
- PK compuesta `(category_id, place_id)`

### `media_assets`
- `id` uuid PK
- `tenant_id` uuid FK → `tenants.id` ON DELETE CASCADE
- `place_id` uuid NULL FK → `places.id` ON DELETE SET NULL
- `disk` varchar(32) NOT NULL
- `path` varchar(512) NOT NULL
- `thumbnail_path` varchar(512) NULL
- `original_name` varchar(255) NOT NULL (solo metadato sanitizado; nunca usado como ruta)
- `mime_type` varchar(64) NOT NULL
- `size_bytes` bigint NOT NULL
- `width` integer NULL
- `height` integer NULL
- `alt_text` varchar(255) NOT NULL DEFAULT `''`
- `kind` varchar(16) NOT NULL (`image`, `video`)
- `sort_order` integer NOT NULL DEFAULT `0`
- `timestamps`
- INDEX `(tenant_id, place_id, sort_order)`

### `comments`
- `id` uuid PK
- `tenant_id` uuid FK → `tenants.id` ON DELETE CASCADE
- `place_id` uuid FK → `places.id` ON DELETE CASCADE
- `user_id` uuid FK → `users.id` ON DELETE CASCADE
- `rating` smallint NOT NULL CHECK (`rating BETWEEN 1 AND 5`)
- `body` text NOT NULL
- `status` varchar(16) NOT NULL DEFAULT `'pending'` (`pending`, `approved`, `rejected`)
- `moderated_by` uuid NULL FK → `users.id` ON DELETE SET NULL
- `moderated_at` timestamp NULL
- `timestamps`
- INDEX `(tenant_id, place_id, status, created_at DESC)`

### `contact_messages`
- `id` uuid PK
- `tenant_id` uuid FK → `tenants.id` ON DELETE CASCADE
- `name` varchar(120) NOT NULL
- `email` varchar(255) NOT NULL
- `subject` varchar(180) NOT NULL
- `body` text NOT NULL
- `created_at` timestamp NOT NULL

### Seeders limpios de demostración
- `PurullenaTenantSeeder`: municipio de Purullena (Granada), categorías (`Monumentos`, `Hostelería`, `Servicios`, `Guía`), puntos reales extraídos de v1 y textos históricos propios (sin *Cantar de mio Cid*). Los lugares destacados de `settings.featuredPlaceIds` se resuelven por `slug` al insertar.
- `MacaelTenantSeeder`: municipio de Macael (Almería), categorías y puntos reales extraídos de `MacaelSeeder` (revisando cada registro para no incluir datos personales privados). Los lugares destacados de `settings.featuredPlaceIds` se resuelven por `slug` al insertar.
- `DemoUsersSeeder`: solo cuentas sintéticas `*.example` con contraseñas fuertes/configurables por entorno y documentadas exclusivamente para desarrollo local (`superadmin@celiacity.example`, `admin@purullena.example`, `admin@macael.example`, `editor@macael.example`, `visitor@celiacity.example`).

---

## 6. Seguridad y manejo de errores

- **Autenticación y privacidad**: registro mínimo (`name`, `email`, `password`). Se eliminan `phone`, `movilphone`, `borndate`, `address` y `photo` obligatorio. Contraseñas hasheadas siempre. `is_super_admin` y `role` jamás asignables en masa.
- **DTOs de salida explícitos**: Inertia/JSON solo recibe proyecciones seguras (`PublicAuthorDto`: solo `id`, `name`, `avatarUrl`). Nunca se serializan modelos `User` completos.
- **Uploads seguros**:
  - Allowlist estricta por MIME real (`finfo`) y extensión: `image/jpeg`, `image/png`, `image/webp`, `image/avif` (máx. 8 MB por imagen). Vídeo opcional desactivado por defecto salvo configuración explícita (`video/mp4`, `video/webm`, máx. configurable).
  - Nombres generados como UUID en `storage/app/public/tenants/{tenantId}/...` (servidos vía `storage:link` o S3/R2 en producción). Prohibido escribir en `public/uploads/`.
  - `ProcessUploadedImageJob` re-codifica a WebP, genera miniatura y elimina EXIF.
- **XSS y sanitización**: `description_html` de TipTap se filtra en servidor con `Symfony\Component\HtmlSanitizer` (allowlist estricta de etiquetas de formato y enlaces `http`/`https`). Los comentarios se guardan y renderizan como texto plano.
- **Contacto**: `SendContactMessage` envía el correo al `contactEmail` del tenant (con `replyTo` del remitente, nunca `to` del remitente) y aplica rate limiting (`5 req/10 min` por IP).
- **Rutas eliminadas**: `/clear-cache`, `/route-cache`, `/config-cache`, `/view-clear`.
- **Cabeceras HTTP**: middleware con `X-Content-Type-Options: nosniff`, `X-Frame-Options: DENY`, `Referrer-Policy: strict-origin-when-cross-origin`, `Permissions-Policy` restrictiva y `Content-Security-Policy` compatible con Inertia/Vite y el servidor de tiles configurado.
- **Manejo de errores**: excepciones de dominio (`DomainException` y subclases) traducidas en un único handler a códigos HTTP apropiados (`404` recurso inexistente o de otro tenant, `403` sin permiso, `422` validación, `429` límite de peticiones).

---

## 7. Frontend, 3 temas propios y accesibilidad

### Rutas principales
- Plataforma (cuando no hay tenant activo en modo `subdomain`/`path`):
  - `/` — presentación del proyecto, acceso a los municipios demo (`Purullena`, `Macael`) y explicación breve de la arquitectura.
- Tenant público (resuelto por subdominio o prefijo `/t/{tenant}`):
  - `/` — portada del pueblo según el tema activo.
  - `/guia` — mapa interactivo Leaflet + filtros por categoría + ficha lateral sincronizada.
  - `/lugares/{slug}` — ficha de lugar con galería accesible, mapa, contacto, valoraciones y comentarios.
  - `/categorias/{slug}` — listado filtrado por categoría.
  - `/contacto` — formulario conectado al email del municipio.
- Panel de administración (`/admin` dentro del tenant):
  - `/admin` — resumen del municipio (lugares publicados/borrador, comentarios pendientes, media).
  - `/admin/lugares` — CRUD completo con TipTap y selector de coordenadas en mapa Leaflet.
  - `/admin/categorias` — CRUD y reordenación.
  - `/admin/recursos` — biblioteca multimedia con subida validada, `alt_text` obligatorio y asociación a lugares.
  - `/admin/comentarios` — cola de moderación (`pending` / `approved` / `rejected`).
  - `/admin/ajustes` — configuración del municipio (`TenantSettings`), tema visual y previsualización.
  - `/admin/miembros` — gestión de roles del tenant (`tenant_admin`, `editor`, `member`).
  - `/perfil` — perfil del usuario autenticado (editar nombre/avatar, cambiar contraseña, borrar propia cuenta).

### Sistema de 3 temas con tokens CSS
Un único conjunto de componentes Vue consume variables semánticas (`--cc-bg`, `--cc-surface`, `--cc-ink`, `--cc-muted`, `--cc-accent`, `--cc-border`, `--cc-font-display`, `--cc-font-body`) con soporte de modo claro/oscuro/sistema:
1. **`editorial`**: sobrio y tipográfico (*Archivo* + *JetBrains Mono*), estética alineada con `abdell.dev`.
2. **`patrimonio`**: tonos piedra/terracota cálidos, serif de lectura y énfasis fotográfico para municipios históricos como Purullena.
3. **`atlas`**: layout con mapa protagonista en pantalla dividida y tarjetas compactas, ideal para rutas como Macael.

### Accesibilidad (WCAG 2.2 AA)
- HTML semántico correcto (sin `<header>` en `<head>` ni etiquetas rotas), *skip link*, foco visible, navegación por teclado en modales/galería/mapa, `alt` obligatorio en recursos multimedia, contraste verificado en claro y oscuro en los 3 temas y compatibilidad para auditar con **Vado**.

---

## 8. Estrategia de testing y CI

1. **Tests de Dominio (Pest Unit)**: invariantes de Value Objects (`Coordinates`, `Slug`, `Rating`, `TenantSettings`), transiciones de `PlaceStatus` y `ModerationStatus`.
2. **Tests de Arquitectura (`Pest arch()`)**: cumplimiento estricto de fronteras `Domain` / `Application` / `Infrastructure`.
3. **Tests de Feature y Seguridad (Pest Feature con PostgreSQL en CI)**:
   - Aislamiento multi-tenant cruzado (Purullena vs. Macael) en lectura, edición, borrado, comentarios, media y ajustes.
   - Autorización por rol (`super_admin`, `tenant_admin`, `editor`, `member`, invitado).
   - Validación real de uploads (rechazo de `.php` disfrazado, tamaño excesivo y extensiones no permitidas).
   - Sanitización XSS en descripciones de lugares y renderizado de comentarios.
   - Flujo completo de moderación (publicar → pendiente → aprobar/rechazar).
   - Envío de contacto dirigido al `contactEmail` del tenant y nunca al remitente.
4. **Tests Frontend (Vitest + Playwright)**:
   - Unit tests de componentes clave (selector de tema, filtros de guía, validación de formularios).
   - E2E en Playwright: navegación pública, cambio de tenant, filtro en mapa, login + creación/edición de lugar + moderación de comentario.
5. **Calidad estática**: Laravel Pint + PHPStan (Larastan nivel 8) + `tsc --noEmit`.
6. **GitHub Actions (`.github/workflows/ci.yml`)**: ejecuta todo lo anterior en cada push y pull request contra PostgreSQL 17.

---

## 9. Plan de transición Git y limpieza del repositorio

1. El estado actual (`7e3c52e`) queda etiquetado como `v1-legacy` (sin reescribir los 493 commits).
2. Todo el trabajo de v2 se desarrolla en `feat/v2-modernization` mediante commits pequeños, descriptivos y **sin trailer `Co-authored-by`**.
3. En la limpieza inicial de `feat/v2-modernization`:
   - Se elimina `public/uploads/` del árbol de trabajo y se añade a `.gitignore`.
   - Se elimina el archivo vacío suelto `pointofinterests` en la raíz.
   - Se elimina `composer.lock` de `.gitignore` para versionarlo y garantizar builds reproducibles en Docker y CI.
   - Se corrige `Dockerfile` y `Makefile` (sin `cd docker &&`).

---

## 10. Documentación pública (estándar `abdell.dev`)

- `README.md`: propósito, arquitectura en diagrama Mermaid, captura/demo de los 3 temas, arranque en Docker en 2 comandos, credenciales demo locales y enlace al tag `v1-legacy`.
- `docs/architecture/001-modular-monolith-ddd.md`
- `docs/architecture/002-shared-schema-multitenancy.md`
- `docs/architecture/003-inertia-vue-over-separate-spa.md`
- `docs/architecture/004-v1-legacy-audit.md`
- `CONTRIBUTING.md`, `SECURITY.md`, `LICENSE` (MIT), `CHANGELOG.md` actualizado.
- Preparación final para publicar caso de estudio + pareja de artículos (`01 Cómo se usa` y `02 Por dentro`) y auditoría con **Vado** en `abdell.dev`.
