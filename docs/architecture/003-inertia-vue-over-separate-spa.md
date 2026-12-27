# ADR 003: Inertia.js 2 + Vue 3 + Tailwind CSS v4 en lugar de SPA/API separada

- **Estado:** Aceptado
- **Fecha:** 2026-12-27

## Contexto

`v1-legacy` mezclaba vistas Blade con HTML inválido (`<header>` dentro de `<head>`), Bootstrap 4.5.3 y 4.5.2 simultáneos, Tailwind 2.0.2 y 2.2.9 simultáneos, jQuery duplicado y CKEditor 4 EOL, haciendo llamadas AJAX para rehidratar datos que el servidor ya había consultado.

Al plantear v2 había tres opciones realistas para la presentación: (1) Laravel + Inertia.js 2 + Vue 3 + TypeScript + Tailwind CSS v4, (2) API REST en Laravel + Nuxt separado, o (3) Filament/Livewire.

## Decisión

Usar **Inertia.js 2 + Vue 3 + TypeScript + Tailwind CSS v4** dentro del mismo repositorio y proceso de build (Vite 6).

- Sesiones y CSRF nativos de Laravel (sin gestión extra de CORS, refresh tokens ni doble dominio).
- Contratos de props tipados en `resources/js/types/index.ts` alineados con `CatalogPresenter` y `HandleInertiaRequests`.
- Cero dependencias de jQuery, Bootstrap o CDNs externos: Leaflet (con sus PNG de marcadores) y @awesomeeditor/ui-vue (Awesome Editor) se empaquetan en *chunks* bajo demanda desde Vite.
- Tres temas propios (`editorial`, `patrimonio`, `atlas`) implementados con variables semánticas `--cc-*`, `color-scheme` y `light-dark()` — sin duplicar vistas Blade ni mantener 5 plantillas de terceros incompatibles.
- Arranque de tema sin FOUC mediante `public/theme-init.js` (archivo mismo origen compatible con CSP estricta `script-src 'self'`).

## Alternativas descartadas

- **API REST + Nuxt separado:** útil cuando varios clientes independientes (móvil nativo, socios externos) consumen la API, pero duplica despliegue, autenticación y DTOs. Los casos de uso en `src/*/Application` quedan listos para exponer una API JSON en el futuro sin duplicar lógica.
- **Filament para el panel admin:** muy productivo, pero oculta el código de UI propio del proyecto si uno de los objetivos es enseñar arquitectura y frontend Vue 3 + TS propios.

## Consecuencias

- **Positivas:** un solo repositorio, un solo despliegue, bundles pequeños (`53.22 kB` CSS / `10.64 kB` gzip), carga bajo demanda de Leaflet y @awesomeeditor/ui-vue (Awesome Editor), y tipos verificados con `vue-tsc --noEmit`.
- **Costes:** si más adelante se construye una app móvil nativa, habrá que añadir controladores API y autenticación por tokens sobre los casos de uso existentes.
