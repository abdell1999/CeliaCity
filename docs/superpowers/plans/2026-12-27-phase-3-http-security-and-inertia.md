# CeliaCity v2 — Phase 3: HTTP Layer, Security Hardening, Media Jobs & Inertia Controllers Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.
>
> **Repo rule:** All commits MUST omit any `Co-authored-by` trailer. All work happens on branch `feat/v2-modernization`.

**Goal:** Wire every bounded context from Phases 1–2 into a hardened Laravel 12 + Inertia 2 HTTP layer with security headers, strict exception-to-HTTP mapping, minimal-PII auth & profile management, tenant-scoped RBAC middleware, a secure image upload pipeline with queued WebP conversion & EXIF stripping, public + `/admin` controllers, and comprehensive cross-tenant HTTP security tests.

**Architecture:** Thin controllers in `app/Http/Controllers/` (and `src/*/Infrastructure/Http/` where appropriate) delegate all business rules to Phase 2 Application use cases. Every tenant route resolves `TenantContext` via `ResolveTenantMiddleware`, generates mode-agnostic URLs via `URL::defaults()`, and returns strictly projected Inertia props (never raw Eloquent models or private user fields).

**Tech Stack:** PHP 8.4, Laravel 12, Inertia.js 2, Intervention Image 3, PostgreSQL 17, Redis, Pest 3, Larastan 3 (lvl 8), Laravel Pint.

---

### Task Breakdown (Phase 3)

1. **Task 1 — Security Headers, Exception Mapping, Rate Limiters, `config/map.php` & Shared Inertia Props**
   - `config/map.php` (`tile_url`, `tile_attribution`).
   - `SecurityHeadersMiddleware` (`X-Content-Type-Options`, `X-Frame-Options`, `Referrer-Policy`, `Permissions-Policy`, `Content-Security-Policy`).
   - `bootstrap/app.php` exception rendering (`*NotFoundException` -> 404, `Unauthorized*` -> 403, `InvalidValueObjectException`/`DuplicateSlugException`/`InvalidPlaceTransitionException` -> 422 or redirect with validation errors).
   - Rate limiters in `AppServiceProvider` (`login`, `register`, `comments`, `contact`, `uploads`).
   - `ResolveTenantMiddleware` managing `URL::defaults(['tenant' => $slug])` and clearing in `finally`.
   - `HandleInertiaRequests` sharing strictly safe `tenant`, `auth.user`, `flash`, `mapConfig`, `tenancyMode`.
2. **Task 2 — Auth & Profile (Minimal PII, Strong Hashing, Rate-Limited)**
   - `AuthController` (`showLogin`, `login`, `showRegister`, `register`, `logout`).
   - `ProfileController` (`edit`, `update`, `updatePassword`, `destroy`).
   - Feature tests for auth lifecycle, minimal registration, session regeneration, no `is_super_admin` escalation, password verification on update/delete.
3. **Task 3 — Role Middleware (`EnsureTenantRole`), Platform Landing & Public Tenant Controllers**
   - `EnsureTenantRole` (`content` = `TenantAdmin|Editor|SuperAdmin`, `admin` = `TenantAdmin|SuperAdmin`; `403` for authenticated unauthorized users, redirect to login for guests).
   - `routes/web.php` mounting tenant routes cleanly across `path` (`/t/{tenant}`), `subdomain`, and `single` modes.
   - `PlatformHomeController`, `TenantHomeController`, `GuideController`, `PlaceShowController`, `CategoryShowController`, `ContactController`, `CommentController`.
4. **Task 4 — Secure Image Upload Pipeline & `ProcessUploadedImageJob`**
   - `config/media.php` (`disk`, `max_image_bytes`, `allowed_mime_types`, `thumbnail_width`).
   - `StoreUploadedImage` validation + real MIME/`getimagesize()` check + UUID storage path under `tenants/{tenantId}/...` (NEVER `public/uploads/`).
   - `ProcessUploadedImageJob` (`ShouldQueue`, explicit `tenantId`/`mediaId`, restores & clears `TenantContext` in `try/finally`, re-encodes to WebP + thumbnail + strips EXIF via Intervention Image 3).
   - Security tests rejecting disguised PHP files, SVGs, oversized files, and verifying WebP/thumbnail output + tenant context cleanup.
5. **Task 5 — Admin CMS Controllers (`/admin/...`)**
   - `AdminDashboardController`, `AdminPlaceController`, `AdminCategoryController`, `AdminMediaController`, `AdminCommentController`, `AdminSettingsController`, `AdminMemberController`.
   - RBAC: `Settings` & `Members` require `admin`; `Dashboard`, `Places`, `Categories`, `Media`, `Comments` require `content`.
6. **Task 6 — HTTP Security & Cross-Tenant Isolation Suite + Full CI Gate**
   - `tests/Feature/Http/TenantIsolationHttpTest.php` exercising cross-tenant access, role boundaries, draft visibility, zero PII leaks in Inertia props, security headers, and `404` on legacy Artisan routes (`/clear-cache`, etc.).
   - Run full backend CI gate: `pint --test && phpstan analyse --memory-limit=512M && pest`.

---

### Verification Gate

- Every PHP file starts with `<?php\n\ndeclare(strict_types=1);`
- Zero `@phpstan-ignore` suppressions across `app/` and `src/`
- Zero `Co-authored-by` trailers in any commit
- `docker compose run --rm app sh -c "./vendor/bin/pint --test && ./vendor/bin/phpstan analyse --memory-limit=512M && ./vendor/bin/pest"` exits `0` with 0 skipped tests.
