# Changelog

Todos los cambios relevantes de CeliaCity se documentan en este archivo.

## [2.1.0] — 2026-12-28 (`main`)

### Añadido
- **Integración real de librerías propias:** `@awesomeeditor/ui-vue`, `theme-flow/vue`, `locale-flow/vue` + `locale-flow/check`.
- **Multidioma completo (`ES / EN / AR` con RTL real):** UI, SSR `<html lang dir>`, CSS lógico al 100 %, fechas localizadas, `defaultLocale`/`enabledLocales` en `TenantSettings`, tablas `place_translations` y `category_translations` en PostgreSQL y pestañas con Awesome Editor por idioma.
- **Cumplimiento RGPD / LSSI-CE:** `/legal/aviso-legal`, `/legal/privacidad`, `/legal/cookies`, banner y modal `cc_consent` sin patrones oscuros y bloqueo real de OpenStreetMap hasta consentimiento.
- **SEO, QR y GPX 1.1:** `sitemap.xml` dinámico, `robots.txt`, Open Graph + `JSON-LD TouristAttraction` (con horarios y accesibilidad), códigos QR SVG por lugar y descarga GPX 1.1 para lugares y rutas.
- **API pública REST v1 + OpenAPI 3.1:** `/api/v1/openapi.json`, municipios, categorías, lugares e itinerarios con paginación, filtros, localización y *rate limit* (`60 req/min`).
- **Rutas guiadas (`Itinerary`):** `/rutas`, `/rutas/{slug}`, *polyline* en Leaflet, descarga GPX `<rte>`, CRUD con ordenación en `/admin/rutas` y seeder para *Ruta del Mármol* y *Ruta Patrimonial y Casas Cueva*.
- **Ficha práctica y accesibilidad:** horarios, entrada/tarifa, silla de ruedas, aparcamiento, audioguía y enlace *«Cómo llegar»*.
- **Trazabilidad y gobierno:** registro de actividad editorial (`audit_logs` en `/admin/actividad`) cubriendo lugares, categorías, rutas, medios, comentarios, miembros, ajustes y municipios; panel **SuperAdmin** (`/superadmin/municipios`) protegido por `EnsureSuperAdmin`.
- **PWA offline ligero:** `manifest.webmanifest` (`application/manifest+json`), icono SVG propio, `offline.html`, `sw.js` estricto con la privacidad y `pwa-register.js` compatible con CSP.
- **Calidad y rendimiento:** suite E2E con **Playwright** (9 tests en Chromium), `composer audit` en CI y `manualChunks` en Vite (`app.js` `50.69 kB` / `17.72 kB` gzip).

## [2.0.0] — 2026-12-27 (rama `feat/v2-modernization`)

Reescritura completa manteniendo intacto el proyecto original en el tag `v1-legacy`.

### Añadido
- Arquitectura de monolito modular con DDD y principios SOLID bajo `src/` (`Shared`, `Tenancy`, `Identity`, `Catalog`, `Media`, `Community`, `Contact`).
- Multi-tenancy con esquema compartido (`tenant_id`) y adaptadores `subdomain`, `path` (`/t/{tenant}`) y `single`.
- Esquema PostgreSQL 17 con UUID v7, claves foráneas reales, `UNIQUE (tenant_id, slug)`, `CHECK (rating BETWEEN 1 AND 5)` e índices compuestos.
- Docker Compose moderno (PHP 8.4-fpm, Nginx 1.27, PostgreSQL 17, Redis 7, Mailpit, Node 22).
- Frontend Inertia.js 2 + Vue 3.5 + TypeScript + Tailwind CSS v4 con 3 temas propios (`editorial`, `patrimonio`, `atlas`), claro/oscuro/sistema y `<dialog>` nativo.
- Guía interactiva con Leaflet 1.9 (iconos empaquetados por Vite, búsqueda tolerante a acentos, modo lista/mapa en móvil) y editor @awesomeeditor/ui-vue (Awesome Editor).
- Subida segura de imágenes (`finfo` + `getimagesize()`) y `ProcessUploadedImageJob` (conversión a WebP, miniatura y borrado de EXIF).
- Seeders idempotentes y sin PII para **Purullena** (17 lugares) y **Macael** (31 lugares).
- Calidad y CI: Laravel Pint, PHPStan/Larastan nivel 8 (0 errores, 0 ignores), 305 tests Pest (incluidas 5 reglas `arch()`), Vitest (9 tests) y GitHub Actions.
- ADRs (`001`–`004`), `CONTRIBUTING.md`, `SECURITY.md` y licencia MIT.

### Eliminado respecto a `v1-legacy`
- Fuga de PII en endpoints de comentarios, IDOR, contraseñas en texto plano, XSS por `innerHTML`, rutas públicas de Artisan (`/clear-cache`, etc.), `public/uploads/` versionado, jQuery, Bootstrap, CKEditor 4 EOL y MySQL 5.7.

## [1.0.0-legacy] — 2022-06-20 (tag `v1-legacy`)

Versión original desarrollada en grupo durante el ciclo DAW (493 commits entre noviembre de 2021 y junio de 2022, Laravel 9 + MySQL 5.7 + Blade/jQuery).
