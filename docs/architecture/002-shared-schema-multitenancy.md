# ADR 002: Multi-tenancy con esquema compartido y `TenantResolver` desacoplado

- **Estado:** Aceptado
- **Fecha:** 2026-12-27

## Contexto

En `v1-legacy`, cada instalación servía un único pueblo con opciones guardadas en una tabla `options` indexada por IDs numéricos fijos (`Option::find(16)`, `response.options[8]`, etc.). La hoja de ruta de CeliaCity contempla servir múltiples municipios bajo subdominios (`macael.tu-dominio.xx`, `purullena.tu-dominio.xx`), además de permitir desarrollo local cómodo y despliegue auto-alojado para un único ayuntamiento.

## Decisión

Adoptar **base de datos compartida con esquema compartido (`tenant_id`)** y un puerto `TenantResolver` con tres adaptadores seleccionables mediante `TENANCY_MODE`:

- `subdomain`: resuelve por subdominio (`macael.base-domain`) o dominio personalizado exacto (`tenants.custom_domain`), ignorando subdominios reservados (`www`, `app`, `admin`, `api`, `assets`, `cdn`, `mail`).
- `path`: resuelve por prefijo `/t/{tenant}/...` para desarrollo local sin tocar DNS ni `/etc/hosts` y demos en un único dominio.
- `single`: resuelve siempre el municipio configurado en `TENANCY_DEFAULT_SLUG` para despliegues de un solo ayuntamiento.

### Defensa en profundidad contra fugas entre municipios
1. `TenantContext` enlazado como **`scoped`** en el contenedor de Laravel (nunca estado estático; seguro en colas y servidores de larga vida).
2. `ResolveTenantMiddleware` limpia `TenantContext` antes de resolver y en un bloque `finally` tras cada petición (incluso si hay excepción).
3. `BelongsToTenant` añade el alcance global `TenantScope` y rellena `tenant_id` al crear modelos.
4. **Todos los repositorios filtran explícitamente por `tenant_id`** en cada consulta, y verifican pertenencia de claves relacionadas (por ejemplo, `category_place` y `media_assets.place_id`).
5. La base de datos refuerza el aislamiento con `UNIQUE (tenant_id, slug)` y claves foráneas reales.
6. Los trabajos en cola (`ProcessUploadedImageJob`) serializan `tenantId` y restauran/limpian `TenantContext` en `try/finally`.
7. La suite `tests/Feature/Http/TenantIsolationHttpTest.php` prueba acceso cruzado *Purullena vs. Macael* en cada ruta administrativa y pública.

## Alternativas descartadas

- **Una base de datos por tenant (DB-per-tenant):** complica migraciones, backups, *connection pooling* y tests automatizados para municipios pequeños que rara vez superan unos cientos de registros cada uno.
- **Un despliegue por ayuntamiento sin soporte multi-tenant:** obligaría a mantener múltiples instancias incluso para la demo pública.

## Consecuencias

- **Positivas:** migraciones simples en un solo PostgreSQL 17, URLs agnósticas al modo mediante `URL::defaults(['tenant' => ...])`, pruebas de aislamiento rápidas y fiables.
- **Costes:** cualquier nueva consulta o tabla propiedad de un municipio debe incluir `tenant_id` y su test de aislamiento correspondiente. Si en el futuro un cliente exigiera aislamiento físico, podría evolucionarse hacia RLS de PostgreSQL o base dedicada sin cambiar el dominio.
