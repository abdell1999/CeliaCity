# CeliaCity v2 — Phase 4: Vue 3 + TypeScript + Tailwind v4 Frontend, 3 Themes & Admin UI Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.
>
> **Repo rule:** All commits MUST omit any `Co-authored-by` trailer. All work happens on branch `feat/v2-modernization`.

**Goal:** Replace the minimal placeholder frontend with a complete, accessible (WCAG 2.2 AA), type-safe Vue 3 + TypeScript + Tailwind CSS v4 interface powered by Inertia.js 2, featuring 3 bespoke themes (`editorial`, `patrimonio`, `atlas`) with light/dark/system mode, an interactive Leaflet 1.9 guide map, TipTap rich-text editing, complete `/admin` CMS views, and Vitest unit tests.

**Architecture:** One shared component library consumes semantic CSS custom properties (`--cc-*`) scoped by `[data-theme="..."]` and `html.dark`/`html.light`. No jQuery, no Bootstrap, no external CDN bloat. Strict TypeScript (`vue-tsc --noEmit`) mirrors Phase 3 Inertia prop contracts.

**Tech Stack:** Vue 3.5, Inertia.js 2, TypeScript 5.8, Tailwind CSS v4, Vite 6, Leaflet 1.9, TipTap 2, Lucide icons, Vitest 3 + `@vue/test-utils` + `jsdom`.

---

### Task Breakdown (Phase 4)

1. **Task 1 — Packages, Design Tokens (3 Themes + Dark/Light), Types, Composables & UI Primitives**
   - Install `@tiptap/vue-3`, `@tiptap/starter-kit`, `@tiptap/extension-link`, `jsdom`.
   - `resources/views/app.blade.php` (anti-FOUC theme script, semantic lang, Leaflet-friendly).
   - `resources/css/app.css` (Tailwind v4 + semantic `--cc-*` tokens for `editorial`, `patrimonio`, `atlas` in light & dark modes, verified contrast, skip link & focus-visible rings).
   - `resources/js/types/index.ts`, `resources/js/composables/useTheme.ts`, `resources/js/composables/useTenantUrl.ts`.
   - Shared UI primitives in `resources/js/Components/UI/`: `AppButton.vue`, `AppCard.vue`, `AppBadge.vue`, `AppModal.vue` (native `<dialog>` with focus return & ESC), `FlashBanner.vue`, `ThemeToggle.vue`, `PlaceStatusBadge.vue`, `StarRating.vue`.
2. **Task 2 — Layouts (`PlatformLayout`, `TenantLayout`, `AdminLayout`) & `Platform/Home.vue`**
   - Skip links, proper ARIA landmarks, responsive navigation, user menu, logout POST form.
   - `Platform/Home.vue` showcasing CeliaCity v2, Purullena & Macael live links, architecture highlights, and local demo account note.
   - Remove unused `Welcome.vue` placeholder.
3. **Task 3 — Public Tenant Pages (`Tenant/Home`, `Tenant/CategoryShow`, `Tenant/Contact`, `Tenant/PlaceShow`)**
   - Theme-aware `Tenant/Home.vue` (featured places, categories, municipal story).
   - `Tenant/CategoryShow.vue`, `Tenant/Contact.vue`.
   - `Tenant/PlaceShow.vue` (accessible gallery with keyboard controls, detail map, sanitized HTML body, ratings & comment CRUD honoring ownership/moderation).
4. **Task 4 — Reusable `LeafletMap.vue` & Interactive `Tenant/Guide.vue`**
   - `resources/js/Components/Map/LeafletMap.vue` (uses `mapConfig.tileUrl`, HTTPS, dynamic markers, `fitBounds`, `panTo`, optional draggable coordinate picker mode).
   - `Tenant/Guide.vue` (split-screen desktop map + filterable place list + live preview drawer + mobile List/Map switcher).
5. **Task 5 — Auth, Profile & Full `/admin` CMS Pages**
   - `Auth/Login.vue`, `Auth/Register.vue`, `Profile/Edit.vue`.
   - `resources/js/Components/Editor/RichTextEditor.vue` (TipTap with safe toolbar: headings, bold/italic/underline/strike, lists, blockquote, link, undo/redo).
   - `Admin/Dashboard.vue`, `Admin/Places/Index.vue`, `Admin/Places/Form.vue`, `Admin/Categories/Index.vue`, `Admin/Media/Index.vue`, `Admin/Comments/Index.vue`, `Admin/Settings/Edit.vue`, `Admin/Members/Index.vue`.
6. **Task 6 — Vitest Suite & Full Phase 4 CI Verification**
   - `vitest.config.ts` (`jsdom` environment) + tests for `useTheme`, `useTenantUrl`, `StarRating`, `PlaceStatusBadge`, and `Tenant/Guide` search/category filtering.
   - Verify `npm run typecheck`, `npm test`, `npm run build`, and smoke-check backend `pint --test && phpstan analyse --memory-limit=512M && pest` (0 skipped!).

---

### Verification Gate

- `npm run typecheck` (`vue-tsc --noEmit`) exits `0`
- `npm test` (`vitest run`) exits `0`
- `npm run build` (`vite build`) exits `0`
- Zero jQuery, zero Bootstrap, zero `Co-authored-by` trailers in commits
- `docker compose run --rm app sh -c "./vendor/bin/pest tests/Feature/Http"` passes with real Inertia Vue pages resolved cleanly.
