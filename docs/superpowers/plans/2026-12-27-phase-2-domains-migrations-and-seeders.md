# CeliaCity v2 — Phase 2: Core Domains, Migrations & Clean Seeders Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.
>
> **Repo rule:** All commits MUST omit any `Co-authored-by` trailer. All work happens on branch `feat/v2-modernization` (original project preserved at tag `v1-legacy`).

**Goal:** Implement the PostgreSQL 17 schema (UUID v7 PKs, foreign keys, composite unique constraints, CHECK constraints), `Shared` application ports/adapters, `Identity`, `Catalog`, `Media`, `Community`, and `Contact` bounded contexts (pure-PHP Domain + Application + Eloquent Infrastructure), activate the deferred `BelongsToTenant` trait, and build idempotent, PII-free demo seeders for **Purullena** and **Macael**.

**Architecture:** Continues the modular monolith under `src/` (PSR-4 `CeliaCity\`). `Domain` has zero framework imports; `Application` depends only on `Domain` and ports; `Infrastructure` wires Eloquent, Flysystem, `Symfony\Component\HtmlSanitizer`, and Mail. All 5 `tests/Arch/ArchitectureTest.php` rules become **active (0 skipped)** as soon as `src/*/Application` exists.

**Tech Stack:** PHP 8.4, Laravel 12, PostgreSQL 17, `symfony/html-sanitizer`, Pest 3, PHPStan/Larastan (lvl 8), Laravel Pint.

---

### Task Decomposition (Phase 2)

1. **Task 1:** `Shared` Application ports & Infrastructure adapters + full PostgreSQL 17 migrations (`users` UUID v7, `tenant_memberships`, `categories`, `places`, `category_place`, `media_assets`, `comments`, `contact_messages`) + `app/Models/User.php` update + `SharedServiceProvider`.
2. **Task 2:** `Identity` bounded context (`UserId`, `TenantRole`, `TenantMembership`, `MemberSummary`, repositories, use cases `AssignTenantMemberRole`/`RemoveTenantMember`/`ListTenantMembers`, Eloquent persistence + tests).
3. **Task 3:** `Catalog` Domain & Application (`CategoryId`, `PlaceId`, `PlaceStatus` with transition validation, `Category`, `Place`, repositories, exceptions, CRUD & query use cases with `HtmlSanitizer` + pure-PHP unit tests).
4. **Task 4:** `Catalog` Eloquent Persistence (`BelongsToTenant` trait activated here!, `CategoryModel`, `PlaceModel`, `EloquentCategoryRepository`, `EloquentPlaceRepository`, `DomainServiceProvider`) + PostgreSQL 17 cross-tenant isolation tests.
5. **Task 5:** `Media` bounded context (`MediaId`, `MediaKind`, `MediaAsset`, `MediaStorage` port, use cases, `MediaAssetModel` using `BelongsToTenant`, `EloquentMediaRepository`, `FlysystemMediaStorage` + unit/feature tests).
6. **Task 6:** `Community` bounded context (`CommentId`, `Rating` 1..5 VO, `ModerationStatus` state machine, `CommentAuthor` safe DTO, `Comment`, use cases `PostComment`/`UpdateOwnComment`/`DeleteComment`/`ModerateComment`/`ListApprovedCommentsForPlace`/`ListModerationQueue`, `CommentModel` using `BelongsToTenant`, `EloquentCommentRepository` + unit/feature tests).
7. **Task 7:** `Contact` bounded context (`ContactMessageId`, `ContactMessage`, `ContactMailer` port, `SendContactMessage` sending **to tenant's `contactEmail` with `replyTo` sender**, `ContactMessageModel` using `BelongsToTenant`, `EloquentContactMessageRepository`, `LaravelContactMailer` + tests with `Mail::fake()`).
8. **Task 8:** Idempotent PII-free seeders (`DemoUsersSeeder`, `PurullenaTenantSeeder`, `MacaelTenantSeeder`, `DatabaseSeeder`), `DemoSeedersTest`, and full Phase 2 CI gate (Pint + PHPStan lvl 8 + Pest with **0 skipped arch tests**).

---

### Core Technical Contracts

- **UUID v7 generation:** `Shared\Application\IdGenerator::next(): string` implemented by `StrUuidV7Generator` calling `Illuminate\Support\Str::uuid7()->toString()`.
- **Clock:** `Shared\Application\Clock::now(): \DateTimeImmutable` implemented by `SystemClock`.
- **HTML Sanitizer:** `Shared\Application\HtmlSanitizer::sanitize(string $html): string` implemented by `SymfonyHtmlSanitizer` with a strict allowlist (safe headings, `p`, `br`, `strong`, `em`, `u`, `s`, `ul`, `ol`, `li`, `blockquote`, `a` with `http`/`https` schemes only, `hr`).
- **Transaction Manager:** `Shared\Application\TransactionManager::run(callable $operation): mixed` implemented by `DatabaseTransactionManager` using `DB::transaction()`.
- **Cross-tenant defense:**
  - Every child table has `tenant_id uuid NOT NULL` FK → `tenants.id ON DELETE CASCADE`.
  - `categories` & `places` have `UNIQUE (tenant_id, slug)`.
  - `comments` has `CHECK (rating BETWEEN 1 AND 5)`.
  - `CategoryModel`, `PlaceModel`, `MediaAssetModel`, `CommentModel`, and `ContactMessageModel` all use `BelongsToTenant` (attaching `TenantScope` + auto-filling `tenant_id` on `creating`).
  - Repositories ALSO filter explicitly by `TenantId` passed into every method (defense in depth even if global scope is bypassed!).
- **Safe projections (zero PII leaks):**
  - `User::$fillable` excludes `is_super_admin` and `id`.
  - `CommentAuthor` exposes only `id`, `name`, `avatarPath`.
  - `MemberSummary` exposes only `userId`, `name`, `email`, `avatarPath`, `role` (admin-only listing).
- **Seeders:**
  - `DemoUsersSeeder`: synthetic `*.example` accounts only (`superadmin@celiacity.example`, `admin@purullena.example`, `admin@macael.example`, `editor@macael.example`, `visitor@celiacity.example`). Password configurable via `env('DEMO_USER_PASSWORD', 'ChangeMe123!')`.
  - `PurullenaTenantSeeder`: real Purullena (Granada) points recovered from `v1-legacy:database/seeders/PointofviewSeeder.php` (fixing typo `treatro-municipal` → `teatro-municipal` and writing clean municipal history instead of *Cantar de mio Cid*), `theme = 'patrimonio'`, featured place IDs resolved by slug.
  - `MacaelTenantSeeder`: real Macael (Almería) points recovered from `v1-legacy:database/seeders/MacaelSeeder.php` (dropping personal/placeholder mobile numbers; keeping only public institutional lines or `null`), `theme = 'atlas'`, featured place IDs resolved by slug.
  - Both seeders are **idempotent** (`updateOrCreate` / repository `save` keyed on `(tenant_id, slug)`).

---

### Verification Gate (End of Every Task & Phase 2 Close)

- `docker compose run --rm app sh -c "./vendor/bin/pint --test && ./vendor/bin/phpstan analyse --memory-limit=512M && ./vendor/bin/pest"`
- Every PHP file starts with `<?php\n\ndeclare(strict_types=1);`
- Zero `@phpstan-ignore` suppressions across `app/` and `src/`
- Zero `Co-authored-by` trailers in any commit
