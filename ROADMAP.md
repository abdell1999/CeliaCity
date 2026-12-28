# Roadmap de CeliaCity

Hoja de ruta priorizada tras el lanzamiento de **CeliaCity v2.0** (monolito modular DDD, multi-tenant, Laravel 12 + PHP 8.4 + PostgreSQL 17 + Inertia 2 + Vue 3.5 + Tailwind CSS v4 + Awesome Editor + `theme-flow` + `locale-flow`).

---

## Completado (`v2.0`)
- Arquitectura DDD en `src/` (`Shared`, `Tenancy`, `Identity`, `Catalog`, `Media`, `Community`, `Contact`) con 5 reglas `Pest arch()`.
- Multi-tenancy compartido (`tenant_id`) con resolutores `subdomain`, `path` (`/t/{tenant}`) y `single`.
- Esquema PostgreSQL 17 con UUID v7, FKs reales, `UNIQUE (tenant_id, slug)` y `CHECK (rating BETWEEN 1 AND 5)`.
- Seguridad endurecida: `SecurityHeadersMiddleware` (CSP `script-src 'self'`), validación real MIME/`getimagesize()` + `ProcessUploadedImageJob` (WebP/EXIF), `SymfonyHtmlSanitizer`, RBAC por tenant, *rate limiting* y cero PII en vistas públicas.
- 3 temas propios (`editorial`, `patrimonio`, `atlas`) con `theme-flow/vue`, `color-scheme` y `light-dark()`.
- Integración de **Awesome Editor** (`@awesomeeditor/ui-vue`) y base multidioma `ES/EN` con **`locale-flow/vue` + `vue-i18n` + `locale-flow/check`** y `SetLocaleMiddleware`.
- Seeders idempotentes sin PII para **Purullena** (17 lugares) y **Macael** (31 lugares).

---

## Próximos pasos (alta prioridad)

### 1. *Quick wins* y cierre de base técnica
- [x] Eliminar cabeceras de seguridad duplicadas entre Nginx y `SecurityHeadersMiddleware`.
- [x] SEO técnico por municipio: `sitemap.xml` dinámico, `robots.txt` y metadatos estructurados `JSON-LD` (`TouristAttraction`) + Open Graph en fichas de lugar.
- [x] Códigos QR imprimibles (SVG) por lugar desde el panel `/admin` y la ficha pública, compatibles con `path`, `subdomain` y `single`.
- [x] Base completa `ES/EN/AR` (con soporte RTL en SSR y cliente vía `locale-flow`) en layouts, `Platform/*`, `Tenant/*`, `Auth/*`, `Profile/*` y `Admin/*`, verificada con `locale-flow/check`.
- [x] Cumplimiento legal básico RGPD / LSSI-CE: páginas `/legal/aviso-legal`, `/legal/privacidad`, `/legal/cookies`, banner y modal de consentimiento sin patrones oscuros (`cc_consent`) y bloqueo de mapas externos de OpenStreetMap hasta autorización explícita.
- [ ] Actualizar `theme-flow`, `locale-flow` y `@awesomeeditor/ui-vue` cuando se incorporen las mejoras recogidas en la integración real (`colorSchemeMeta`, `revertToSystem`, `clearValue` en cookies/localStorage, `parseHtml` re-exportado).

### 2. Contenido multidioma real en PostgreSQL (Paso 2 de i18n)
- [x] `defaultLocale` y `enabledLocales` en `TenantSettings` (editables en `Admin/Settings/Edit.vue`).
- [x] Tablas `place_translations` y `category_translations` en PostgreSQL con sanitización HTML en servidor y fallback limpio al idioma por defecto del municipio.
- [x] Pestañas por idioma en `Admin/Places/Form.vue` con Awesome Editor (incluyendo RTL para árabe) y campos de traducción en `Admin/Categories/Index.vue`.

### 3. Presentación pública y verificación E2E
- [x] Fotografías reales con licencia abierta (`CC0 1.0` / `CC BY-SA 4.0`, Wikimedia Commons) para **Macael** y **Purullena** (portadas + 9 lugares emblemáticos), convertidas a **WebP** + miniatura 640 px sin EXIF en `storage/app/public/` y atribución completa en `docs/IMAGE_CREDITS.md`.
- [x] Suite E2E con **Playwright** (`playwright.config.ts`, `tests/e2e/`, 6/6 en Chromium): plataforma, consentimiento de cookies y bloqueo real de OpenStreetMap, páginas legales, cambio ES/EN/AR RTL, tema `theme-flow`, login admin, creación/traducción de lugar con Awesome Editor y limpieza automática.
- [ ] Auditoría en vivo con **Vado** (WCAG 2.2 AA, seguridad, SEO) y publicación de métricas reales en `README.md` y `abdell.dev`.

---

## Siguientes iteraciones (valor añadido)

- [x] **Rutas e itinerarios guiados:** agregado `Itinerary` con paradas ordenadas, *polyline* en Leaflet (respetando consentimiento de cookies), distancia/duración/dificultad, `/rutas` + `/admin/rutas`, descarga GPX 1.1 `<rte>` y seeder para *Ruta del Mármol* y *Ruta Patrimonial y Casas Cueva*.
- [x] **Ficha práctica del visitante:** horarios de apertura, entrada/tarifa, accesibilidad física (silla de ruedas, aparcamiento, audioguía), enlace *«Cómo llegar»* y descarga `.gpx` (GPX 1.1 XML).
- [x] **API pública REST de solo lectura + OpenAPI 3.1:** `/api/v1/openapi.json`, `/api/v1/tenants`, `/api/v1/tenants/{tenant}/categories`, `/api/v1/tenants/{tenant}/places` y `/api/v1/tenants/{tenant}/places/{slug}` reutilizando los casos de uso de `src/*/Application` con `?locale=es|en|ar`, filtros, paginación y *rate limit* (`60 req/min`).
- [x] **Panel SuperAdmin de municipios (`/superadmin/municipios`):** alta, suspensión/reactivación, tema visual y dominios personalizados sin CLI (protegido por `EnsureSuperAdmin`).
- [x] **Audit log editorial en `/admin/actividad`:** tabla `audit_logs` en PostgreSQL y servicio `AuditLogger` registrando cambios en lugares, categorías, rutas y ajustes (solo `tenant_admin` / superadmin, sin PII).
- [x] **Modo offline (PWA) ligero:** `manifest.webmanifest`, icono SVG propio, `offline.html`, `sw.js` (caché solo de assets estáticos del mismo origen, excluyendo `/admin`, `/superadmin`, `/api/` y mapas externos) y registro `pwa-register.js` compatible con CSP `script-src 'self'`.

---

## Fuera de alcance por ahora (YAGNI)

- Facturación / suscripciones (Stripe).
- Onboarding público self-service de ayuntamientos.
- Microservicios o event sourcing completo.
- Chatbots de IA sin un caso de uso real validado por un municipio.
