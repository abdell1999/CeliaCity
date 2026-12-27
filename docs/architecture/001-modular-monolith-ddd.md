# ADR 001: Monolito modular con DDD y arquitectura hexagonal pragmática

- **Estado:** Aceptado
- **Fecha:** 2026-12-27

## Contexto

En `v1-legacy` (2021–2022), la lógica de negocio estaba repartida entre controladores de Laravel, consultas directas a `DB::table()`, `AppServiceProvider::boot()` (11 consultas sin guardia en cada arranque) y scripts jQuery que manipulaban el DOM directamente. Añadir una regla tan simple como moderación de comentarios o rutas por slug obligaba a tocar múltiples vistas y controladores acoplados.

El objetivo de CeliaCity v2 es servir como proyecto público completo en Laravel demostrando separación de responsabilidades real, testeable y mantenible, **sin** caer en sobre-ingeniería innecesaria (microservicios, event sourcing completo o capas vacías).

## Decisión

Organizar el código de negocio en **Bounded Contexts** dentro de `src/` (PSR-4 `CeliaCity\`), manteniendo `app/` como capa fina de integración con Laravel (proveedores, middleware HTTP, presentadores y controladores):

- `Shared`: Value Objects (`EntityId`, `TenantId`, `Slug`, `EmailAddress`, `Coordinates`), excepciones de dominio y puertos transversales (`IdGenerator`, `Clock`, `HtmlSanitizer`, `TransactionManager`).
- `Tenancy`: `Tenant`, `TenantSettings`, `TenantStatus`, `ThemeKey`, `TenantResolver` y adaptadores `subdomain` / `path` / `single`.
- `Identity`: `UserId`, `TenantRole`, `TenantMembership`, `MemberSummary` y gestión de roles por municipio.
- `Catalog`: `Category`, `Place`, `PlaceStatus` (máquina de estados explícita) y casos de uso con sanitización HTML obligatoria.
- `Media`: `MediaAsset`, `MediaKind`, puerto `MediaStorage`, `SecureImageUploader` y `ProcessUploadedImageJob`.
- `Community`: `Comment`, `Rating (1..5)`, `ModerationStatus`, `CommentAuthor` (proyección sin PII) y reglas anti-IDOR.
- `Contact`: `ContactMessage`, protección anti-CRLF, puerto `ContactMailer` y entrega al correo del tenant.

### Reglas verificadas en CI (`tests/Arch/ArchitectureTest.php`)
- `CeliaCity\*\Domain` no importa `Illuminate`, `Inertia`, `Laravel`, `Symfony\Component\HttpFoundation`, `Application` ni `Infrastructure`.
- `CeliaCity\*\Application` no importa `Infrastructure`.
- Todo archivo bajo `CeliaCity\` declara `strict_types=1`.

## Alternativas descartadas

- **CRUD Laravel plano (`app/Models` + controladores gordos):** rápido al principio, pero repite exactamente los problemas de acoplamiento y falta de fronteras de `v1-legacy`.
- **Microservicios:** añadiría complejidad operativa, red y transacciones distribuidas injustificadas para un CMS municipal.
- **Event Sourcing / CQRS completo:** desproporcionado para el volumen y la naturaleza editorial del dominio.

## Consecuencias

- **Positivas:** lógica de dominio probada en PHP puro sin arrancar el framework; fácil sustitución de adaptadores (ej. `TenantResolver`, `MediaStorage`, `HtmlSanitizer`); fronteras vigiladas por tests de arquitectura y PHPStan nivel 8.
- **Costes:** más archivos pequeños y mapeos explícitos entre modelos Eloquent y objetos de dominio (`toDomain()`). En un proyecto de este tamaño el coste es bajo y mejora mucho la lectura de cada caso de uso.
