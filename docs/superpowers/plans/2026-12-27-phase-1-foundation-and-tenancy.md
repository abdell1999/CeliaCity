# CeliaCity v2 — Phase 1: Foundation, Docker, Repo Cleanup & Tenancy Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.
>
> **Repo rule:** All commits MUST omit any `Co-authored-by` trailer. All work happens on branch `feat/v2-modernization` (the original project is preserved at tag `v1-legacy`).

**Goal:** Clean the legacy repository, establish a reproducible Docker Compose stack (PHP 8.4, Nginx, PostgreSQL 17, Redis, Node 22/Vite, Mailpit), scaffold Laravel 12 + Inertia.js 2 + Vue 3 + TypeScript + Tailwind CSS v4 with CI quality gates (Pint, PHPStan lvl 8, Pest + arch tests), and implement the pure-PHP `Shared` and `Tenancy` bounded contexts with multi-mode tenant resolution and isolation tests.

**Architecture:** Modular monolith under `src/` (PSR-4 `CeliaCity\`) keeping `app/` strictly as Laravel glue. `Domain` has zero framework imports (enforced by Pest `arch()` tests). Multi-tenancy uses a shared PostgreSQL schema with `tenant_id` scoping and a `TenantResolver` port supporting `subdomain`, `path` (`/t/{tenant}`), and `single` adapters configured via `TENANCY_MODE`.

**Tech Stack:** PHP 8.4, Laravel 12, PostgreSQL 17, Redis 7, Inertia.js 2, Vue 3, TypeScript, Tailwind CSS v4, Vite, Pest 3, PHPStan/Larastan (lvl 8), Laravel Pint, Docker Compose, GitHub Actions.

**Master Roadmap (sub-plans):**
- **Plan 1 (this file):** Foundation, Docker, Repo Cleanup, CI & `Shared`/`Tenancy` Slice
- **Plan 2:** `Identity`, `Catalog`, `Media`, `Community` & `Contact` Domain/Application Layers, Migrations & Clean Purullena/Macael Seeders
- **Plan 3:** Security Hardening, Auth, Policies, Queue Jobs (WebP/EXIF), HTML Sanitizer & Inertia Controllers
- **Plan 4:** Vue 3 + TypeScript + Tailwind v4 Frontend, 3 WCAG-AA Themes (`editorial`, `patrimonio`, `atlas`), Leaflet Guide & Admin Panel
- **Plan 5:** Playwright E2E, ADRs (`001`–`004`), Public README/CONTRIBUTING/SECURITY/CHANGELOG & Vado Audit

**Prerequisite note:** Docker Desktop must be running on Windows before executing Docker/Composer/Pest verification steps.

---

### File Map (Phase 1)

**Removed legacy artifacts (Task 1):**
- Remove: `public/uploads/` (committed test videos/images)
- Remove: `pointofinterests` (stray 0-byte file at repo root)
- Modify: `.gitignore` (ignore `public/uploads/`, stop ignoring `composer.lock`)

**Infrastructure & tooling (Tasks 2–3):**
- Create: `docker/php/Dockerfile` (PHP 8.4-fpm + extensions + Composer)
- Create: `docker/php/php.ini`
- Create: `docker/nginx/default.conf`
- Modify: `docker-compose.yml` (PHP 8.4, Nginx, PostgreSQL 17, Redis 7, Mailpit, Vite dev profile)
- Modify: `Makefile` (fix broken `cd docker &&` paths, add `test`, `stan`, `lint`, `fresh`, `ci`)
- Create: `.env.example` (updated for PostgreSQL 17, Redis, Mailpit, `TENANCY_*`)
- Create: `phpstan.neon` (level 8 across `app/` and `src/`)
- Create: `pint.json`
- Create: `.github/workflows/ci.yml`

**Pure-PHP `Shared` domain (Task 4):**
- Create: `src/Shared/Domain/Exception/DomainException.php`
- Create: `src/Shared/Domain/Exception/InvalidValueObjectException.php`
- Create: `src/Shared/Domain/ValueObject/EntityId.php`
- Create: `src/Shared/Domain/ValueObject/TenantId.php`
- Create: `src/Shared/Domain/ValueObject/Slug.php`
- Create: `src/Shared/Domain/ValueObject/EmailAddress.php`
- Create: `src/Shared/Domain/ValueObject/Coordinates.php`
- Create: `src/Shared/Domain/DomainEvent.php`
- Test: `tests/Unit/Shared/Domain/ValueObjectsTest.php`

**Pure-PHP `Tenancy` domain & resolution (Tasks 5–7):**
- Create: `src/Tenancy/Domain/TenantStatus.php`
- Create: `src/Tenancy/Domain/ThemeKey.php`
- Create: `src/Tenancy/Domain/TenantSettings.php`
- Create: `src/Tenancy/Domain/Tenant.php`
- Create: `src/Tenancy/Domain/TenantResolutionInput.php`
- Create: `src/Tenancy/Domain/TenantResolver.php`
- Create: `src/Tenancy/Domain/TenantRepository.php`
- Create: `src/Tenancy/Domain/Exception/TenantNotFoundException.php`
- Create: `src/Tenancy/Infrastructure/Context/TenantContext.php`
- Create: `src/Tenancy/Infrastructure/Resolvers/SubdomainTenantResolver.php`
- Create: `src/Tenancy/Infrastructure/Resolvers/PathTenantResolver.php`
- Create: `src/Tenancy/Infrastructure/Resolvers/SingleTenantResolver.php`
- Create: `src/Tenancy/Infrastructure/Persistence/Eloquent/TenantModel.php`
- Create: `src/Tenancy/Infrastructure/Persistence/Eloquent/EloquentTenantRepository.php`
- Create: `src/Tenancy/Infrastructure/Persistence/Eloquent/BelongsToTenant.php`
- Create: `src/Tenancy/Infrastructure/Persistence/Eloquent/TenantScope.php`
- Create: `src/Tenancy/Infrastructure/Http/Middleware/ResolveTenantMiddleware.php`
- Create: `database/migrations/2026_01_01_000001_create_tenants_table.php`
- Create: `config/tenancy.php`
- Create: `app/Providers/TenancyServiceProvider.php`
- Test: `tests/Unit/Tenancy/Domain/TenantSettingsTest.php`
- Test: `tests/Unit/Tenancy/Infrastructure/ResolversTest.php`
- Test: `tests/Feature/Tenancy/ResolveTenantMiddlewareTest.php`
- Test: `tests/Arch/ArchitectureTest.php`

---

### Task 1: Clean Legacy Repo Artifacts & Fix `.gitignore`

**Files:**
- Remove: `public/uploads/`
- Remove: `pointofinterests`
- Modify: `.gitignore`

- [ ] **Step 1: Verify stray files exist and inspect `.gitignore`**

Run:
```powershell
git ls-files public/uploads | Measure-Object | Select-Object -ExpandProperty Count
Test-Path pointofinterests
Get-Content .gitignore
```
Expected: non-zero count of tracked files in `public/uploads`, `True` for `pointofinterests`, and `composer.lock` listed in `.gitignore`.

- [ ] **Step 2: Remove `public/uploads/` and `pointofinterests` from working tree (preserving `v1-legacy` tag)**

Run:
```powershell
git rm -r public/uploads
git rm pointofinterests
```
Expected: files staged for deletion on `feat/v2-modernization` while remaining intact in `v1-legacy`.

- [ ] **Step 3: Update `.gitignore` (ignore `public/uploads/`, track `composer.lock`)**

Replace `.gitignore` with:
```gitignore
/.phpunit.cache
/node_modules
/public/build
/public/hot
/public/storage
/public/uploads
/storage/*.key
/storage/pail
/vendor
.env
.env.backup
.env.production
.phpactor.json
.phpunit.result.cache
docker-compose.override.yml
Homestead.json
Homestead.yaml
npm-debug.log
yarn-error.log
/.idea
/.vscode
/.fleet
/.nova
/.zed
/auth.json
playwright-report
test-results
```

- [ ] **Step 4: Commit cleanup**

```powershell
git add .gitignore
git commit -m "chore: remove legacy uploads and stray files from v2 branch"
```
Expected: clean commit with NO `Co-authored-by` trailer.

---

### Task 2: Replace Docker Stack & Fix `Makefile` (PHP 8.4 + PostgreSQL 17 + Redis + Mailpit)

**Files:**
- Create: `docker/php/Dockerfile`
- Create: `docker/php/php.ini`
- Create: `docker/nginx/default.conf`
- Modify: `docker-compose.yml`
- Modify: `Makefile`
- Modify: `.env.example`

- [ ] **Step 1: Write `docker/php/Dockerfile`**

```dockerfile
FROM php:8.4-fpm-alpine

RUN apk add --no-cache \
    bash \
    curl \
    freetype-dev \
    git \
    icu-dev \
    libjpeg-turbo-dev \
    libpng-dev \
    libwebp-dev \
    libzip-dev \
    oniguruma-dev \
    postgresql-dev \
    unzip \
    && docker-php-ext-configure gd --with-freetype --with-jpeg --with-webp \
    && docker-php-ext-install -j$(nproc) \
        bcmath \
        exif \
        gd \
        intl \
        opcache \
        pcntl \
        pdo_pgsql \
        pgsql \
        zip \
    && apk add --no-cache --virtual .build-deps $PHPIZE_DEPS \
    && pecl install redis \
    && docker-php-ext-enable redis \
    && apk del .build-deps

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer
COPY docker/php/php.ini /usr/local/etc/php/conf.d/99-celiacity.ini

ARG UID=1000
ARG GID=1000
RUN addgroup -g ${GID} app \
    && adduser -u ${UID} -G app -s /bin/bash -D app

WORKDIR /var/www/html
USER app

EXPOSE 9000
CMD ["php-fpm"]
```

- [ ] **Step 2: Write `docker/php/php.ini` and `docker/nginx/default.conf`**

`docker/php/php.ini`:
```ini
upload_max_filesize = 16M
post_max_size = 20M
memory_limit = 256M
max_execution_time = 60
expose_php = Off
zend.assertions = 1
```

`docker/nginx/default.conf`:
```nginx
server {
    listen 80;
    server_name _;
    root /var/www/html/public;
    index index.php;

    client_max_body_size 20M;

    add_header X-Content-Type-Options "nosniff" always;
    add_header X-Frame-Options "DENY" always;
    add_header Referrer-Policy "strict-origin-when-cross-origin" always;

    location / {
        try_files $uri $uri/ /index.php?$query_string;
    }

    location ~ \.php$ {
        try_files $uri =404;
        fastcgi_split_path_info ^(.+\.php)(/.+)$;
        fastcgi_pass app:9000;
        fastcgi_index index.php;
        include fastcgi_params;
        fastcgi_param SCRIPT_FILENAME $document_root$fastcgi_script_name;
        fastcgi_param PATH_INFO $fastcgi_path_info;
    }

    location ~ /\.(?!well-known).* {
        deny all;
    }

    location ^~ /storage/ {
        location ~* \.(php|phtml|phar)$ {
            deny all;
        }
    }
}
```

- [ ] **Step 3: Replace `docker-compose.yml` and `Makefile`**

`docker-compose.yml`:
```yaml
services:
  app:
    build:
      context: .
      dockerfile: docker/php/Dockerfile
    restart: unless-stopped
    working_dir: /var/www/html
    volumes:
      - ./:/var/www/html
    depends_on:
      postgres:
        condition: service_healthy
      redis:
        condition: service_started

  queue:
    build:
      context: .
      dockerfile: docker/php/Dockerfile
    restart: unless-stopped
    working_dir: /var/www/html
    command: php artisan queue:work --tries=3 --timeout=90
    volumes:
      - ./:/var/www/html
    depends_on:
      postgres:
        condition: service_healthy
      redis:
        condition: service_started

  web:
    image: nginx:1.27-alpine
    restart: unless-stopped
    ports:
      - "${APP_PORT:-8080}:80"
    volumes:
      - ./:/var/www/html:ro
      - ./docker/nginx/default.conf:/etc/nginx/conf.d/default.conf:ro
    depends_on:
      - app

  postgres:
    image: postgres:17-alpine
    restart: unless-stopped
    environment:
      POSTGRES_DB: ${DB_DATABASE:-celiacity}
      POSTGRES_USER: ${DB_USERNAME:-celiacity}
      POSTGRES_PASSWORD: ${DB_PASSWORD:-celiacity}
    ports:
      - "${DB_FORWARD_PORT:-5432}:5432"
    volumes:
      - pgdata:/var/lib/postgresql/data
    healthcheck:
      test: ["CMD-SHELL", "pg_isready -U ${DB_USERNAME:-celiacity} -d ${DB_DATABASE:-celiacity}"]
      interval: 5s
      timeout: 5s
      retries: 10

  redis:
    image: redis:7-alpine
    restart: unless-stopped
    volumes:
      - redisdata:/data

  mailpit:
    image: axllent/mailpit:latest
    restart: unless-stopped
    ports:
      - "${MAILPIT_UI_PORT:-8025}:8025"
      - "${MAILPIT_SMTP_PORT:-1025}:1025"

  node:
    image: node:22-alpine
    working_dir: /var/www/html
    command: sh -c "npm install && npm run dev -- --host 0.0.0.0"
    ports:
      - "${VITE_PORT:-5173}:5173"
    volumes:
      - ./:/var/www/html
    profiles: ["frontend"]

volumes:
  pgdata:
  redisdata:
```

`Makefile`:
```makefile
COMPOSE := docker compose

.PHONY: up down build ps logs shell migrate fresh seed test stan lint ci

up:
	$(COMPOSE) up -d

down:
	$(COMPOSE) down

build:
	$(COMPOSE) build --pull

ps:
	$(COMPOSE) ps

logs:
	$(COMPOSE) logs -f

shell:
	$(COMPOSE) exec app bash

migrate:
	$(COMPOSE) exec app php artisan migrate

fresh:
	$(COMPOSE) exec app php artisan migrate:fresh --seed

seed:
	$(COMPOSE) exec app php artisan db:seed

test:
	$(COMPOSE) exec app ./vendor/bin/pest

stan:
	$(COMPOSE) exec app ./vendor/bin/phpstan analyse --memory-limit=512M

lint:
	$(COMPOSE) exec app ./vendor/bin/pint --test

ci: lint stan test
```

- [ ] **Step 4: Update `.env.example`**

```env
APP_NAME=CeliaCity
APP_ENV=local
APP_KEY=
APP_DEBUG=true
APP_URL=http://localhost:8080
APP_PORT=8080

APP_LOCALE=es
APP_FALLBACK_LOCALE=es
APP_FAKER_LOCALE=es_ES

TENANCY_MODE=path
TENANCY_BASE_DOMAIN=celiacity.localhost
TENANCY_DEFAULT_SLUG=purullena
TENANCY_PATH_PREFIX=t

DB_CONNECTION=pgsql
DB_HOST=postgres
DB_PORT=5432
DB_DATABASE=celiacity
DB_USERNAME=celiacity
DB_PASSWORD=celiacity

SESSION_DRIVER=redis
SESSION_LIFETIME=120
SESSION_ENCRYPT=true
SESSION_PATH=/
SESSION_DOMAIN=null

QUEUE_CONNECTION=redis
CACHE_STORE=redis
REDIS_HOST=redis
REDIS_PASSWORD=null
REDIS_PORT=6379

FILESYSTEM_DISK=public

MAIL_MAILER=smtp
MAIL_HOST=mailpit
MAIL_PORT=1025
MAIL_USERNAME=null
MAIL_PASSWORD=null
MAIL_FROM_ADDRESS="noreply@celiacity.example"
MAIL_FROM_NAME="${APP_NAME}"

MAP_TILE_URL="https://tile.openstreetmap.org/{z}/{x}/{y}.png"
MAP_TILE_ATTRIBUTION="&copy; OpenStreetMap contributors"

VITE_APP_NAME="${APP_NAME}"
```

- [ ] **Step 5: Validate `docker-compose.yml` syntax**

Run: `docker compose config --quiet`
Expected: exit code 0 (valid Compose YAML).

- [ ] **Step 6: Commit Docker & Makefile overhaul**

```powershell
git add docker docker-compose.yml Makefile .env.example
git commit -m "build: modernize docker stack to PHP 8.4, PostgreSQL 17, Redis and Mailpit"
```

---

### Task 3: Upgrade to Laravel 12 + Inertia 2 + Vue 3 + TypeScript + Tailwind v4 + Quality Tools

**Files:**
- Modify: `composer.json` (Laravel 12, PHP `^8.4`, Inertia 2, `intervention/image`, `symfony/html-sanitizer`, Pest 3, Larastan 3, Pint; remove `laravel/ui`, `laraveles/spanish`, `fruitcake/laravel-cors`, `laravel/sail`)
- Create: `composer.lock` (committed!)
- Modify: `package.json` (Vue 3, `@inertiajs/vue3`, TypeScript, Tailwind CSS v4, `@tailwindcss/vite`, Vite 6, Vitest, Leaflet 1.9, TipTap)
- Create: `phpstan.neon`
- Create: `pint.json`
- Create: `.github/workflows/ci.yml`
- Modify: `bootstrap/app.php` (Laravel 12 structure)
- Create: `vite.config.ts`, `tsconfig.json`

- [ ] **Step 1: Verify Docker Desktop is running before installing Composer packages**

Run: `docker info --format '{{.ServerVersion}}'`
Expected: version string printed (e.g. `29.10.2`). If not running, start Docker Desktop first.

- [ ] **Step 2: Build the PHP 8.4 app image and bootstrap clean Laravel 12 skeleton preserving `src/`, `docs/`, `docker/`, `tests/`**

Run:
```powershell
docker compose build app
docker compose run --rm --no-deps app sh -c "composer create-project laravel/laravel:^12.0 /tmp/l12 --no-interaction --prefer-dist && cp -a /tmp/l12/artisan /tmp/l12/bootstrap /tmp/l12/config /tmp/l12/public/index.php /tmp/l12/composer.json /tmp/l12/composer.lock /var/www/html/ && rm -rf /tmp/l12"
```
Expected: Laravel 12 core files copied cleanly without touching `docs/`, `docker/`, `docker-compose.yml`, `Makefile`, or `.git`.

- [ ] **Step 3: Require runtime & dev dependencies and register PSR-4 `CeliaCity\` → `src/`**

Run:
```powershell
docker compose run --rm --no-deps app composer require \
  inertiajs/inertia-laravel:^2.0 \
  intervention/image:^3.11 \
  symfony/html-sanitizer:^7.2 \
  tightenco/ziggy:^2.4
docker compose run --rm --no-deps app composer require --dev \
  pestphp/pest:^3.7 \
  pestphp/pest-plugin-laravel:^3.1 \
  larastan/larastan:^3.1 \
  laravel/pint:^1.21 \
  mockery/mockery:^1.6
```
Then update `autoload.psr-4` in `composer.json` to include:
```json
"CeliaCity\\": "src/"
```
And regenerate autoload:
```powershell
docker compose run --rm --no-deps app composer dump-autoload
```
Expected: `composer.lock` updated and autoload includes `CeliaCity\`.

- [ ] **Step 4: Remove legacy v1 packages/JS/views safely (kept in `v1-legacy` tag)**

Remove legacy v1 files superseded by v2:
- `webpack.mix.js`, `server.php`, `.htaccess`, `.styleci.yml`
- `app/Http/Controllers/*` (v1 controllers)
- `app/Http/Middleware/Administrate.php`, `app/Http/Middleware/CargarCategorias.php`
- `app/Models/*` (v1 models)
- `public/assets/` (v1 duplicated templates/jQuery/Bootstrap/fonts)
- `resources/views/includes/`, `resources/views/categories/`, `resources/views/comments/`, `resources/views/options/`, `resources/views/pointofinterests/`, `resources/views/resources/`, `resources/views/team/`, `resources/views/users/`, `resources/views/layouts/`
- `database/migrations/2021_*`, `database/migrations/2022_*`

Note: Keep `database/seeders/PointofviewSeeder.php` and `database/seeders/MacaelSeeder.php` temporarily in a `docs/legacy-seed-reference/` or read directly from `git show v1-legacy:database/seeders/MacaelSeeder.php` during Plan 2! Prefer reading from `v1-legacy` so the working tree stays spotless.

- [ ] **Step 5: Create `phpstan.neon`, `pint.json`, and `.github/workflows/ci.yml`**

`phpstan.neon`:
```neon
includes:
    - vendor/larastan/larastan/extension.neon

parameters:
    paths:
        - app
        - src
    level: 8
    tmpDir: storage/framework/cache/phpstan
```

`pint.json`:
```json
{
    "preset": "laravel",
    "rules": {
        "declare_strict_types": true,
        "final_class": false,
        "ordered_imports": {
            "sort_algorithm": "alpha"
        },
        "no_unused_imports": true
    }
}
```

`.github/workflows/ci.yml`:
```yaml
name: CI

on:
  push:
    branches: [main, feat/v2-modernization]
  pull_request:

jobs:
  backend:
    runs-on: ubuntu-latest
    services:
      postgres:
        image: postgres:17-alpine
        env:
          POSTGRES_DB: celiacity_test
          POSTGRES_USER: celiacity
          POSTGRES_PASSWORD: secret
        ports:
          - 5432:5432
        options: >-
          --health-cmd="pg_isready -U celiacity -d celiacity_test"
          --health-interval=5s
          --health-timeout=5s
          --health-retries=10

    env:
      APP_ENV: testing
      DB_CONNECTION: pgsql
      DB_HOST: 127.0.0.1
      DB_PORT: 5432
      DB_DATABASE: celiacity_test
      DB_USERNAME: celiacity
      DB_PASSWORD: secret
      CACHE_STORE: array
      SESSION_DRIVER: array
      QUEUE_CONNECTION: sync
      MAIL_MAILER: array

    steps:
      - uses: actions/checkout@v4

      - uses: shivammathur/setup-php@v2
        with:
          php-version: '8.4'
          extensions: pdo_pgsql, gd, intl, exif, bcmath, zip
          coverage: none

      - name: Install Composer dependencies
        run: composer install --prefer-dist --no-progress --no-interaction

      - name: Copy env & generate app key
        run: |
          cp .env.example .env
          php artisan key:generate

      - name: Pint (code style)
        run: ./vendor/bin/pint --test

      - name: PHPStan (level 8)
        run: ./vendor/bin/phpstan analyse --memory-limit=512M

      - name: Pest (unit, arch, feature)
        run: ./vendor/bin/pest --ci

  frontend:
    runs-on: ubuntu-latest
    steps:
      - uses: actions/checkout@v4

      - uses: actions/setup-node@v4
        with:
          node-version: 22
          cache: npm

      - run: npm ci
      - run: npx tsc --noEmit
      - run: npm run build
```

- [ ] **Step 6: Verify `composer.json` / `package.json` tooling & commit Laravel 12 baseline**

Run:
```powershell
npm install vue@^3.5 @inertiajs/vue3@^2.0 tailwindcss@^4.0 @tailwindcss/vite@^4.0 vite@^6.2 @vitejs/plugin-vue@^5.2 typescript@^5.8 vue-tsc@^2.2 lucide-vue-next leaflet@^1.9 @types/leaflet vitest@^3.0 @vue/test-utils@^2.4
git add -A
git commit -m "build: scaffold Laravel 12, Inertia 2, Vue 3, Tailwind v4 and CI gates"
```
Expected: clean Laravel 12 + Inertia 2 baseline committed with `composer.lock` tracked and NO `Co-authored-by` trailer.

---

### Task 4: Implement Pure-PHP `Shared` Domain Value Objects (TDD)

**Files:**
- Create: `src/Shared/Domain/Exception/DomainException.php`
- Create: `src/Shared/Domain/Exception/InvalidValueObjectException.php`
- Create: `src/Shared/Domain/DomainEvent.php`
- Create: `src/Shared/Domain/ValueObject/EntityId.php`
- Create: `src/Shared/Domain/ValueObject/TenantId.php`
- Create: `src/Shared/Domain/ValueObject/Slug.php`
- Create: `src/Shared/Domain/ValueObject/EmailAddress.php`
- Create: `src/Shared/Domain/ValueObject/Coordinates.php`
- Test: `tests/Unit/Shared/Domain/ValueObjectsTest.php`

- [ ] **Step 1: Write failing unit tests in `tests/Unit/Shared/Domain/ValueObjectsTest.php`**

```php
<?php

declare(strict_types=1);

use CeliaCity\Shared\Domain\Exception\InvalidValueObjectException;
use CeliaCity\Shared\Domain\ValueObject\Coordinates;
use CeliaCity\Shared\Domain\ValueObject\EmailAddress;
use CeliaCity\Shared\Domain\ValueObject\Slug;
use CeliaCity\Shared\Domain\ValueObject\TenantId;

it('validates TenantId as UUID', function (): void {
    $id = TenantId::fromString('01950f4c-8d12-7b22-a3e1-1d09f34a0001');
    expect($id->value())->toBe('01950f4c-8d12-7b22-a3e1-1d09f34a0001');
    expect($id->equals(TenantId::fromString('01950f4c-8d12-7b22-a3e1-1d09f34a0001')))->toBeTrue();
});

it('rejects invalid TenantId', function (): void {
    TenantId::fromString('not-a-uuid');
})->throws(InvalidValueObjectException::class);

it('normalizes Spanish text into a clean Slug', function (): void {
    expect(Slug::fromText('Iglesia Parroquial de San Martín!')->value())
        ->toBe('iglesia-parroquial-de-san-martin');
    expect(Slug::fromText('Peña de los Enamorados')->value())
        ->toBe('pena-de-los-enamorados');
});

it('rejects empty slug input', function (): void {
    Slug::fromText('   !!!   ');
})->throws(InvalidValueObjectException::class);

it('normalizes and validates EmailAddress', function (): void {
    $email = EmailAddress::fromString('  Info@Macael.Example  ');
    expect($email->value())->toBe('info@macael.example');
});

it('rejects invalid EmailAddress', function (): void {
    EmailAddress::fromString('invalid-email');
})->throws(InvalidValueObjectException::class);

it('validates geographic Coordinates bounds', function (): void {
    $coords = new Coordinates(37.332719, -2.304780);
    expect($coords->latitude())->toBe(37.332719);
    expect($coords->longitude())->toBe(-2.304780);
});

it('rejects out-of-range Coordinates', function (float $lat, float $lng): void {
    new Coordinates($lat, $lng);
})->with([
    [91.0, 0.0],
    [-91.0, 0.0],
    [0.0, 181.0],
    [0.0, -181.0],
])->throws(InvalidValueObjectException::class);
```

- [ ] **Step 2: Run Pest to verify tests fail**

Run: `docker compose exec app ./vendor/bin/pest tests/Unit/Shared/Domain/ValueObjectsTest.php`
Expected: FAIL (classes not found).

- [ ] **Step 3: Implement `Shared\Domain` exceptions, event interface, and Value Objects (zero Laravel imports)**

`src/Shared/Domain/Exception/DomainException.php`:
```php
<?php

declare(strict_types=1);

namespace CeliaCity\Shared\Domain\Exception;

abstract class DomainException extends \RuntimeException {}
```

`src/Shared/Domain/Exception/InvalidValueObjectException.php`:
```php
<?php

declare(strict_types=1);

namespace CeliaCity\Shared\Domain\Exception;

final class InvalidValueObjectException extends DomainException
{
    public static function because(string $reason): self
    {
        return new self($reason);
    }
}
```

`src/Shared/Domain/DomainEvent.php`:
```php
<?php

declare(strict_types=1);

namespace CeliaCity\Shared\Domain;

interface DomainEvent
{
    public function occurredAt(): \DateTimeImmutable;
}
```

`src/Shared/Domain/ValueObject/EntityId.php`:
```php
<?php

declare(strict_types=1);

namespace CeliaCity\Shared\Domain\ValueObject;

use CeliaCity\Shared\Domain\Exception\InvalidValueObjectException;

readonly class EntityId
{
    private const UUID_PATTERN = '/^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/i';

    protected function __construct(private string $value)
    {
        if (preg_match(self::UUID_PATTERN, $value) !== 1) {
            throw InvalidValueObjectException::because(sprintf('Invalid UUID value: "%s".', $value));
        }
    }

    public static function fromString(string $value): static
    {
        return new static(strtolower(trim($value)));
    }

    public function value(): string
    {
        return $this->value;
    }

    public function equals(self $other): bool
    {
        return $this->value === $other->value && static::class === $other::class;
    }

    public function __toString(): string
    {
        return $this->value;
    }
}
```

`src/Shared/Domain/ValueObject/TenantId.php`:
```php
<?php

declare(strict_types=1);

namespace CeliaCity\Shared\Domain\ValueObject;

final readonly class TenantId extends EntityId {}
```

`src/Shared/Domain/ValueObject/Slug.php`:
```php
<?php

declare(strict_types=1);

namespace CeliaCity\Shared\Domain\ValueObject;

use CeliaCity\Shared\Domain\Exception\InvalidValueObjectException;

final readonly class Slug
{
    private const PATTERN = '/^[a-z0-9]+(?:-[a-z0-9]+)*$/';

    private function __construct(private string $value)
    {
        if ($value === '' || preg_match(self::PATTERN, $value) !== 1) {
            throw InvalidValueObjectException::because(sprintf('Invalid slug value: "%s".', $value));
        }
    }

    public static function fromString(string $value): self
    {
        return new self(strtolower(trim($value)));
    }

    public static function fromText(string $text): self
    {
        $transliterated = iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $text);
        $source = is_string($transliterated) ? $transliterated : $text;
        $normalized = strtolower(trim($source));
        $normalized = (string) preg_replace('/[^a-z0-9]+/', '-', $normalized);
        $normalized = trim($normalized, '-');

        if ($normalized === '') {
            throw InvalidValueObjectException::because('Cannot generate a slug from empty text.');
        }

        return new self($normalized);
    }

    public function value(): string
    {
        return $this->value;
    }

    public function equals(self $other): bool
    {
        return $this->value === $other->value;
    }

    public function __toString(): string
    {
        return $this->value;
    }
}
```

`src/Shared/Domain/ValueObject/EmailAddress.php`:
```php
<?php

declare(strict_types=1);

namespace CeliaCity\Shared\Domain\ValueObject;

use CeliaCity\Shared\Domain\Exception\InvalidValueObjectException;

final readonly class EmailAddress
{
    private string $value;

    private function __construct(string $value)
    {
        $normalized = strtolower(trim($value));

        if (filter_var($normalized, FILTER_VALIDATE_EMAIL) === false) {
            throw InvalidValueObjectException::because(sprintf('Invalid email address: "%s".', $value));
        }

        $this->value = $normalized;
    }

    public static function fromString(string $value): self
    {
        return new self($value);
    }

    public function value(): string
    {
        return $this->value;
    }

    public function equals(self $other): bool
    {
        return $this->value === $other->value;
    }

    public function __toString(): string
    {
        return $this->value;
    }
}
```

`src/Shared/Domain/ValueObject/Coordinates.php`:
```php
<?php

declare(strict_types=1);

namespace CeliaCity\Shared\Domain\ValueObject;

use CeliaCity\Shared\Domain\Exception\InvalidValueObjectException;

final readonly class Coordinates
{
    public function __construct(
        private float $latitude,
        private float $longitude,
    ) {
        if ($latitude < -90.0 || $latitude > 90.0) {
            throw InvalidValueObjectException::because('Latitude must be between -90 and 90.');
        }

        if ($longitude < -180.0 || $longitude > 180.0) {
            throw InvalidValueObjectException::because('Longitude must be between -180 and 180.');
        }
    }

    public function latitude(): float
    {
        return $this->latitude;
    }

    public function longitude(): float
    {
        return $this->longitude;
    }
}
```

- [ ] **Step 4: Run tests and verify PASS**

Run: `docker compose exec app ./vendor/bin/pest tests/Unit/Shared/Domain/ValueObjectsTest.php`
Expected: PASS (all assertions green).

- [ ] **Step 5: Commit `Shared\Domain`**

```powershell
git add src/Shared/Domain tests/Unit/Shared/Domain/ValueObjectsTest.php
git commit -m "feat(shared): add pure PHP domain value objects and exceptions"
```

---

### Task 5: Implement `Tenancy` Domain Model & Resolvers (TDD)

**Files:**
- Create: `src/Tenancy/Domain/TenantStatus.php`
- Create: `src/Tenancy/Domain/ThemeKey.php`
- Create: `src/Tenancy/Domain/TenantSettings.php`
- Create: `src/Tenancy/Domain/Tenant.php`
- Create: `src/Tenancy/Domain/TenantResolutionInput.php`
- Create: `src/Tenancy/Domain/TenantResolver.php`
- Create: `src/Tenancy/Domain/TenantRepository.php`
- Create: `src/Tenancy/Domain/Exception/TenantNotFoundException.php`
- Create: `src/Tenancy/Infrastructure/Context/TenantContext.php`
- Create: `src/Tenancy/Infrastructure/Resolvers/SubdomainTenantResolver.php`
- Create: `src/Tenancy/Infrastructure/Resolvers/PathTenantResolver.php`
- Create: `src/Tenancy/Infrastructure/Resolvers/SingleTenantResolver.php`
- Test: `tests/Unit/Tenancy/Infrastructure/ResolversTest.php`

- [ ] **Step 1: Write failing resolver tests in `tests/Unit/Tenancy/Infrastructure/ResolversTest.php`**

```php
<?php

declare(strict_types=1);

use CeliaCity\Shared\Domain\ValueObject\EmailAddress;
use CeliaCity\Shared\Domain\ValueObject\Slug;
use CeliaCity\Shared\Domain\ValueObject\TenantId;
use CeliaCity\Tenancy\Domain\Tenant;
use CeliaCity\Tenancy\Domain\TenantRepository;
use CeliaCity\Tenancy\Domain\TenantResolutionInput;
use CeliaCity\Tenancy\Domain\TenantSettings;
use CeliaCity\Tenancy\Domain\TenantStatus;
use CeliaCity\Tenancy\Domain\ThemeKey;
use CeliaCity\Tenancy\Infrastructure\Resolvers\PathTenantResolver;
use CeliaCity\Tenancy\Infrastructure\Resolvers\SingleTenantResolver;
use CeliaCity\Tenancy\Infrastructure\Resolvers\SubdomainTenantResolver;

function makeTenant(string $slug, ?string $customDomain = null): Tenant
{
    return new Tenant(
        id: TenantId::fromString('01950f4c-8d12-7b22-a3e1-1d09f34a0010'),
        slug: Slug::fromString($slug),
        customDomain: $customDomain,
        name: ucfirst($slug),
        tagline: 'Guía municipal',
        status: TenantStatus::Active,
        theme: ThemeKey::Editorial,
        settings: new TenantSettings(
            shortDescription: 'Descripción breve',
            longDescription: 'Descripción larga',
            history: 'Historia',
            contactEmail: EmailAddress::fromString('info@'.$slug.'.example'),
            mapCenterLat: 37.3327,
            mapCenterLng: -2.3047,
            mapZoom: 15,
            commentModeration: true,
        ),
    );
}

it('resolves tenant by subdomain and ignores reserved subdomains', function (): void {
    $macael = makeTenant('macael');
    $repo = Mockery::mock(TenantRepository::class);
    $repo->shouldReceive('findActiveByCustomDomain')->andReturnNull();
    $repo->shouldReceive('findActiveBySlug')
        ->with(Mockery::on(fn (Slug $s) => $s->value() === 'macael'))
        ->andReturn($macael);

    $resolver = new SubdomainTenantResolver($repo, 'celiacity.es', ['www', 'admin', 'api']);

    expect($resolver->resolve(new TenantResolutionInput('macael.celiacity.es', '/')))->toBe($macael);
    expect($resolver->resolve(new TenantResolutionInput('www.celiacity.es', '/')))->toBeNull();
    expect($resolver->resolve(new TenantResolutionInput('celiacity.es', '/')))->toBeNull();
});

it('resolves tenant by custom domain first', function (): void {
    $macael = makeTenant('macael', 'turismomacael.example');
    $repo = Mockery::mock(TenantRepository::class);
    $repo->shouldReceive('findActiveByCustomDomain')->with('turismomacael.example')->andReturn($macael);

    $resolver = new SubdomainTenantResolver($repo, 'celiacity.es', ['www']);

    expect($resolver->resolve(new TenantResolutionInput('turismomacael.example', '/guia')))->toBe($macael);
});

it('resolves tenant by path prefix /t/{tenant}', function (): void {
    $purullena = makeTenant('purullena');
    $repo = Mockery::mock(TenantRepository::class);
    $repo->shouldReceive('findActiveBySlug')
        ->with(Mockery::on(fn (Slug $s) => $s->value() === 'purullena'))
        ->andReturn($purullena);

    $resolver = new PathTenantResolver($repo, 't');

    expect($resolver->resolve(new TenantResolutionInput('localhost', '/t/purullena/guia')))->toBe($purullena);
    expect($resolver->resolve(new TenantResolutionInput('localhost', '/')))->toBeNull();
});

it('resolves configured default tenant in single mode', function (): void {
    $purullena = makeTenant('purullena');
    $repo = Mockery::mock(TenantRepository::class);
    $repo->shouldReceive('findActiveBySlug')
        ->with(Mockery::on(fn (Slug $s) => $s->value() === 'purullena'))
        ->andReturn($purullena);

    $resolver = new SingleTenantResolver($repo, Slug::fromString('purullena'));

    expect($resolver->resolve(new TenantResolutionInput('localhost', '/')))->toBe($purullena);
});
```

- [ ] **Step 2: Run Pest to verify tests fail**

Run: `docker compose exec app ./vendor/bin/pest tests/Unit/Tenancy/Infrastructure/ResolversTest.php`
Expected: FAIL (classes not found).

- [ ] **Step 3: Implement `Tenancy\Domain` and the three resolver adapters**

`src/Tenancy/Domain/TenantStatus.php`:
```php
<?php

declare(strict_types=1);

namespace CeliaCity\Tenancy\Domain;

enum TenantStatus: string
{
    case Active = 'active';
    case Suspended = 'suspended';
    case Archived = 'archived';

    public function isAccessible(): bool
    {
        return $this === self::Active;
    }
}
```

`src/Tenancy/Domain/ThemeKey.php`:
```php
<?php

declare(strict_types=1);

namespace CeliaCity\Tenancy\Domain;

enum ThemeKey: string
{
    case Editorial = 'editorial';
    case Patrimonio = 'patrimonio';
    case Atlas = 'atlas';
}
```

`src/Tenancy/Domain/TenantSettings.php`:
```php
<?php

declare(strict_types=1);

namespace CeliaCity\Tenancy\Domain;

use CeliaCity\Shared\Domain\Exception\InvalidValueObjectException;
use CeliaCity\Shared\Domain\ValueObject\Coordinates;
use CeliaCity\Shared\Domain\ValueObject\EmailAddress;

final readonly class TenantSettings
{
    /** @param list<string> $featuredPlaceIds */
    public function __construct(
        public string $shortDescription,
        public string $longDescription,
        public string $history,
        public EmailAddress $contactEmail,
        public float $mapCenterLat,
        public float $mapCenterLng,
        public int $mapZoom = 15,
        public bool $commentModeration = true,
        public ?string $seoTitle = null,
        public ?string $seoDescription = null,
        public ?string $ownerName = null,
        public ?string $logoPath = null,
        public ?string $faviconPath = null,
        public ?string $coverPath = null,
        public ?string $secondaryCoverPath = null,
        public array $featuredPlaceIds = [],
    ) {
        new Coordinates($mapCenterLat, $mapCenterLng);

        if ($mapZoom < 1 || $mapZoom > 20) {
            throw InvalidValueObjectException::because('Map zoom must be between 1 and 20.');
        }
    }

    /** @return array<string, mixed> */
    public function toArray(): array
    {
        return [
            'shortDescription' => $this->shortDescription,
            'longDescription' => $this->longDescription,
            'history' => $this->history,
            'contactEmail' => $this->contactEmail->value(),
            'mapCenterLat' => $this->mapCenterLat,
            'mapCenterLng' => $this->mapCenterLng,
            'mapZoom' => $this->mapZoom,
            'commentModeration' => $this->commentModeration,
            'seoTitle' => $this->seoTitle,
            'seoDescription' => $this->seoDescription,
            'ownerName' => $this->ownerName,
            'logoPath' => $this->logoPath,
            'faviconPath' => $this->faviconPath,
            'coverPath' => $this->coverPath,
            'secondaryCoverPath' => $this->secondaryCoverPath,
            'featuredPlaceIds' => $this->featuredPlaceIds,
        ];
    }

    /** @param array<string, mixed> $data */
    public static function fromArray(array $data): self
    {
        return new self(
            shortDescription: (string) ($data['shortDescription'] ?? ''),
            longDescription: (string) ($data['longDescription'] ?? ''),
            history: (string) ($data['history'] ?? ''),
            contactEmail: EmailAddress::fromString((string) ($data['contactEmail'] ?? '')),
            mapCenterLat: (float) ($data['mapCenterLat'] ?? 0.0),
            mapCenterLng: (float) ($data['mapCenterLng'] ?? 0.0),
            mapZoom: (int) ($data['mapZoom'] ?? 15),
            commentModeration: (bool) ($data['commentModeration'] ?? true),
            seoTitle: isset($data['seoTitle']) ? (string) $data['seoTitle'] : null,
            seoDescription: isset($data['seoDescription']) ? (string) $data['seoDescription'] : null,
            ownerName: isset($data['ownerName']) ? (string) $data['ownerName'] : null,
            logoPath: isset($data['logoPath']) ? (string) $data['logoPath'] : null,
            faviconPath: isset($data['faviconPath']) ? (string) $data['faviconPath'] : null,
            coverPath: isset($data['coverPath']) ? (string) $data['coverPath'] : null,
            secondaryCoverPath: isset($data['secondaryCoverPath']) ? (string) $data['secondaryCoverPath'] : null,
            featuredPlaceIds: array_values(array_map('strval', (array) ($data['featuredPlaceIds'] ?? []))),
        );
    }
}
```

`src/Tenancy/Domain/Tenant.php`:
```php
<?php

declare(strict_types=1);

namespace CeliaCity\Tenancy\Domain;

use CeliaCity\Shared\Domain\ValueObject\Slug;
use CeliaCity\Shared\Domain\ValueObject\TenantId;

final readonly class Tenant
{
    public function __construct(
        public TenantId $id,
        public Slug $slug,
        public ?string $customDomain,
        public string $name,
        public ?string $tagline,
        public TenantStatus $status,
        public ThemeKey $theme,
        public TenantSettings $settings,
    ) {}
}
```

`src/Tenancy/Domain/TenantResolutionInput.php`:
```php
<?php

declare(strict_types=1);

namespace CeliaCity\Tenancy\Domain;

final readonly class TenantResolutionInput
{
    public function __construct(
        public string $host,
        public string $path,
    ) {}
}
```

`src/Tenancy/Domain/TenantResolver.php`:
```php
<?php

declare(strict_types=1);

namespace CeliaCity\Tenancy\Domain;

interface TenantResolver
{
    public function resolve(TenantResolutionInput $input): ?Tenant;
}
```

`src/Tenancy/Domain/TenantRepository.php`:
```php
<?php

declare(strict_types=1);

namespace CeliaCity\Tenancy\Domain;

use CeliaCity\Shared\Domain\ValueObject\Slug;
use CeliaCity\Shared\Domain\ValueObject\TenantId;

interface TenantRepository
{
    public function findById(TenantId $id): ?Tenant;

    public function findActiveBySlug(Slug $slug): ?Tenant;

    public function findActiveByCustomDomain(string $domain): ?Tenant;

    /** @return list<Tenant> */
    public function allActive(): array;

    public function save(Tenant $tenant): void;
}
```

`src/Tenancy/Domain/Exception/TenantNotFoundException.php`:
```php
<?php

declare(strict_types=1);

namespace CeliaCity\Tenancy\Domain\Exception;

use CeliaCity\Shared\Domain\Exception\DomainException;

final class TenantNotFoundException extends DomainException
{
    public static function forSlug(string $slug): self
    {
        return new self(sprintf('Tenant "%s" was not found or is inactive.', $slug));
    }

    public static function missingContext(): self
    {
        return new self('No active tenant context is bound for the current operation.');
    }
}
```

`src/Tenancy/Infrastructure/Context/TenantContext.php`:
```php
<?php

declare(strict_types=1);

namespace CeliaCity\Tenancy\Infrastructure\Context;

use CeliaCity\Shared\Domain\ValueObject\TenantId;
use CeliaCity\Tenancy\Domain\Exception\TenantNotFoundException;
use CeliaCity\Tenancy\Domain\Tenant;

final class TenantContext
{
    private ?Tenant $tenant = null;

    public function set(Tenant $tenant): void
    {
        $this->tenant = $tenant;
    }

    public function clear(): void
    {
        $this->tenant = null;
    }

    public function current(): ?Tenant
    {
        return $this->tenant;
    }

    public function require(): Tenant
    {
        return $this->tenant ?? throw TenantNotFoundException::missingContext();
    }

    public function id(): ?TenantId
    {
        return $this->tenant?->id;
    }

    public function requireId(): TenantId
    {
        return $this->require()->id;
    }
}
```

`src/Tenancy/Infrastructure/Resolvers/SubdomainTenantResolver.php`:
```php
<?php

declare(strict_types=1);

namespace CeliaCity\Tenancy\Infrastructure\Resolvers;

use CeliaCity\Shared\Domain\ValueObject\Slug;
use CeliaCity\Tenancy\Domain\Tenant;
use CeliaCity\Tenancy\Domain\TenantRepository;
use CeliaCity\Tenancy\Domain\TenantResolutionInput;
use CeliaCity\Tenancy\Domain\TenantResolver;

final readonly class SubdomainTenantResolver implements TenantResolver
{
    /** @param list<string> $reservedSubdomains */
    public function __construct(
        private TenantRepository $tenants,
        private string $baseDomain,
        private array $reservedSubdomains = ['www', 'app', 'admin', 'api', 'assets', 'cdn', 'mail'],
    ) {}

    public function resolve(TenantResolutionInput $input): ?Tenant
    {
        $host = strtolower(trim($input->host));

        $byCustomDomain = $this->tenants->findActiveByCustomDomain($host);
        if ($byCustomDomain !== null) {
            return $byCustomDomain;
        }

        $suffix = '.'.strtolower(trim($this->baseDomain));
        if (! str_ends_with($host, $suffix)) {
            return null;
        }

        $subdomain = substr($host, 0, -strlen($suffix));
        if ($subdomain === '' || str_contains($subdomain, '.') || in_array($subdomain, $this->reservedSubdomains, true)) {
            return null;
        }

        try {
            $slug = Slug::fromString($subdomain);
        } catch (\CeliaCity\Shared\Domain\Exception\InvalidValueObjectException) {
            return null;
        }

        return $this->tenants->findActiveBySlug($slug);
    }
}
```

`src/Tenancy/Infrastructure/Resolvers/PathTenantResolver.php`:
```php
<?php

declare(strict_types=1);

namespace CeliaCity\Tenancy\Infrastructure\Resolvers;

use CeliaCity\Shared\Domain\ValueObject\Slug;
use CeliaCity\Tenancy\Domain\Tenant;
use CeliaCity\Tenancy\Domain\TenantRepository;
use CeliaCity\Tenancy\Domain\TenantResolutionInput;
use CeliaCity\Tenancy\Domain\TenantResolver;

final readonly class PathTenantResolver implements TenantResolver
{
    public function __construct(
        private TenantRepository $tenants,
        private string $prefix = 't',
    ) {}

    public function resolve(TenantResolutionInput $input): ?Tenant
    {
        $segments = array_values(array_filter(explode('/', trim($input->path, '/'))));

        if (count($segments) < 2 || $segments[0] !== $this->prefix) {
            return null;
        }

        try {
            $slug = Slug::fromString($segments[1]);
        } catch (\CeliaCity\Shared\Domain\Exception\InvalidValueObjectException) {
            return null;
        }

        return $this->tenants->findActiveBySlug($slug);
    }
}
```

`src/Tenancy/Infrastructure/Resolvers/SingleTenantResolver.php`:
```php
<?php

declare(strict_types=1);

namespace CeliaCity\Tenancy\Infrastructure\Resolvers;

use CeliaCity\Shared\Domain\ValueObject\Slug;
use CeliaCity\Tenancy\Domain\Tenant;
use CeliaCity\Tenancy\Domain\TenantRepository;
use CeliaCity\Tenancy\Domain\TenantResolutionInput;
use CeliaCity\Tenancy\Domain\TenantResolver;

final readonly class SingleTenantResolver implements TenantResolver
{
    public function __construct(
        private TenantRepository $tenants,
        private Slug $defaultSlug,
    ) {}

    public function resolve(TenantResolutionInput $input): ?Tenant
    {
        return $this->tenants->findActiveBySlug($this->defaultSlug);
    }
}
```

- [ ] **Step 4: Run tests and verify PASS**

Run: `docker compose exec app ./vendor/bin/pest tests/Unit/Tenancy/Infrastructure/ResolversTest.php`
Expected: PASS.

- [ ] **Step 5: Commit `Tenancy` domain & resolvers**

```powershell
git add src/Tenancy tests/Unit/Tenancy/Infrastructure/ResolversTest.php
git commit -m "feat(tenancy): add domain model, TenantContext and multi-mode resolvers"
```

---

### Task 6: Add `tenants` Migration, Eloquent Repository, Global `TenantScope`, Middleware & Provider

**Files:**
- Create: `database/migrations/2026_01_01_000001_create_tenants_table.php`
- Create: `config/tenancy.php`
- Create: `src/Tenancy/Infrastructure/Persistence/Eloquent/TenantModel.php`
- Create: `src/Tenancy/Infrastructure/Persistence/Eloquent/EloquentTenantRepository.php`
- Create: `src/Tenancy/Infrastructure/Persistence/Eloquent/TenantScope.php`
- Create: `src/Tenancy/Infrastructure/Persistence/Eloquent/BelongsToTenant.php`
- Create: `src/Tenancy/Infrastructure/Http/Middleware/ResolveTenantMiddleware.php`
- Create: `app/Providers/TenancyServiceProvider.php`
- Modify: `bootstrap/providers.php`
- Test: `tests/Feature/Tenancy/ResolveTenantMiddlewareTest.php`

- [ ] **Step 1: Write migration, config, Eloquent repository, `TenantScope`, trait, middleware and provider**

`database/migrations/2026_01_01_000001_create_tenants_table.php`:
```php
<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tenants', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->string('slug', 64)->unique();
            $table->string('custom_domain', 255)->nullable()->unique();
            $table->string('name', 120);
            $table->string('tagline', 255)->nullable();
            $table->string('status', 20)->default('active')->index();
            $table->string('theme', 24)->default('editorial');
            $table->jsonb('settings');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tenants');
    }
};
```

`config/tenancy.php`:
```php
<?php

declare(strict_types=1);

return [
    'mode' => env('TENANCY_MODE', 'path'), // subdomain | path | single
    'base_domain' => env('TENANCY_BASE_DOMAIN', 'celiacity.localhost'),
    'default_slug' => env('TENANCY_DEFAULT_SLUG', 'purullena'),
    'path_prefix' => env('TENANCY_PATH_PREFIX', 't'),
    'reserved_subdomains' => ['www', 'app', 'admin', 'api', 'assets', 'cdn', 'mail'],
];
```

`src/Tenancy/Infrastructure/Persistence/Eloquent/TenantModel.php`:
```php
<?php

declare(strict_types=1);

namespace CeliaCity\Tenancy\Infrastructure\Persistence\Eloquent;

use Illuminate\Database\Eloquent\Model;

/**
 * @property string $id
 * @property string $slug
 * @property string|null $custom_domain
 * @property string $name
 * @property string|null $tagline
 * @property string $status
 * @property string $theme
 * @property array<string, mixed> $settings
 */
final class TenantModel extends Model
{
    protected $table = 'tenants';

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = [
        'id',
        'slug',
        'custom_domain',
        'name',
        'tagline',
        'status',
        'theme',
        'settings',
    ];

    protected function casts(): array
    {
        return [
            'settings' => 'array',
        ];
    }
}
```

`src/Tenancy/Infrastructure/Persistence/Eloquent/EloquentTenantRepository.php`:
```php
<?php

declare(strict_types=1);

namespace CeliaCity\Tenancy\Infrastructure\Persistence\Eloquent;

use CeliaCity\Shared\Domain\ValueObject\Slug;
use CeliaCity\Shared\Domain\ValueObject\TenantId;
use CeliaCity\Tenancy\Domain\Tenant;
use CeliaCity\Tenancy\Domain\TenantRepository;
use CeliaCity\Tenancy\Domain\TenantSettings;
use CeliaCity\Tenancy\Domain\TenantStatus;
use CeliaCity\Tenancy\Domain\ThemeKey;

final class EloquentTenantRepository implements TenantRepository
{
    public function findById(TenantId $id): ?Tenant
    {
        $model = TenantModel::query()->find($id->value());

        return $model !== null ? $this->toDomain($model) : null;
    }

    public function findActiveBySlug(Slug $slug): ?Tenant
    {
        $model = TenantModel::query()
            ->where('slug', $slug->value())
            ->where('status', TenantStatus::Active->value)
            ->first();

        return $model !== null ? $this->toDomain($model) : null;
    }

    public function findActiveByCustomDomain(string $domain): ?Tenant
    {
        $model = TenantModel::query()
            ->where('custom_domain', strtolower(trim($domain)))
            ->where('status', TenantStatus::Active->value)
            ->first();

        return $model !== null ? $this->toDomain($model) : null;
    }

    public function allActive(): array
    {
        return TenantModel::query()
            ->where('status', TenantStatus::Active->value)
            ->orderBy('name')
            ->get()
            ->map(fn (TenantModel $model): Tenant => $this->toDomain($model))
            ->all();
    }

    public function save(Tenant $tenant): void
    {
        TenantModel::query()->updateOrCreate(
            ['id' => $tenant->id->value()],
            [
                'slug' => $tenant->slug->value(),
                'custom_domain' => $tenant->customDomain,
                'name' => $tenant->name,
                'tagline' => $tenant->tagline,
                'status' => $tenant->status->value,
                'theme' => $tenant->theme->value,
                'settings' => $tenant->settings->toArray(),
            ],
        );
    }

    private function toDomain(TenantModel $model): Tenant
    {
        return new Tenant(
            id: TenantId::fromString($model->id),
            slug: Slug::fromString($model->slug),
            customDomain: $model->custom_domain,
            name: $model->name,
            tagline: $model->tagline,
            status: TenantStatus::from($model->status),
            theme: ThemeKey::from($model->theme),
            settings: TenantSettings::fromArray($model->settings),
        );
    }
}
```

`src/Tenancy/Infrastructure/Persistence/Eloquent/TenantScope.php`:
```php
<?php

declare(strict_types=1);

namespace CeliaCity\Tenancy\Infrastructure\Persistence\Eloquent;

use CeliaCity\Tenancy\Infrastructure\Context\TenantContext;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Scope;

/** @implements Scope<Model> */
final class TenantScope implements Scope
{
    public function apply(Builder $builder, Model $model): void
    {
        $tenantId = app(TenantContext::class)->id();

        if ($tenantId !== null) {
            $builder->where($model->qualifyColumn('tenant_id'), $tenantId->value());
        }
    }
}
```

`src/Tenancy/Infrastructure/Persistence/Eloquent/BelongsToTenant.php`:
```php
<?php

declare(strict_types=1);

namespace CeliaCity\Tenancy\Infrastructure\Persistence\Eloquent;

use CeliaCity\Tenancy\Infrastructure\Context\TenantContext;
use Illuminate\Database\Eloquent\Model;

trait BelongsToTenant
{
    protected static function bootBelongsToTenant(): void
    {
        static::addGlobalScope(new TenantScope);

        static::creating(function (Model $model): void {
            if ($model->getAttribute('tenant_id') === null) {
                $model->setAttribute('tenant_id', app(TenantContext::class)->requireId()->value());
            }
        });
    }
}
```

`src/Tenancy/Infrastructure/Http/Middleware/ResolveTenantMiddleware.php`:
```php
<?php

declare(strict_types=1);

namespace CeliaCity\Tenancy\Infrastructure\Http\Middleware;

use CeliaCity\Tenancy\Domain\TenantResolutionInput;
use CeliaCity\Tenancy\Domain\TenantResolver;
use CeliaCity\Tenancy\Infrastructure\Context\TenantContext;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

final readonly class ResolveTenantMiddleware
{
    public function __construct(
        private TenantResolver $resolver,
        private TenantContext $context,
    ) {}

    public function handle(Request $request, Closure $next, string $requirement = 'required'): Response
    {
        $tenant = $this->resolver->resolve(new TenantResolutionInput(
            host: $request->getHost(),
            path: '/'.$request->path(),
        ));

        if ($tenant === null && $requirement === 'required') {
            abort(404);
        }

        if ($tenant !== null) {
            $this->context->set($tenant);
        }

        try {
            return $next($request);
        } finally {
            $this->context->clear();
        }
    }
}
```

`app/Providers/TenancyServiceProvider.php`:
```php
<?php

declare(strict_types=1);

namespace App\Providers;

use CeliaCity\Shared\Domain\ValueObject\Slug;
use CeliaCity\Tenancy\Domain\TenantRepository;
use CeliaCity\Tenancy\Domain\TenantResolver;
use CeliaCity\Tenancy\Infrastructure\Context\TenantContext;
use CeliaCity\Tenancy\Infrastructure\Persistence\Eloquent\EloquentTenantRepository;
use CeliaCity\Tenancy\Infrastructure\Resolvers\PathTenantResolver;
use CeliaCity\Tenancy\Infrastructure\Resolvers\SingleTenantResolver;
use CeliaCity\Tenancy\Infrastructure\Resolvers\SubdomainTenantResolver;
use Illuminate\Support\ServiceProvider;

final class TenancyServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->scoped(TenantContext::class);
        $this->app->bind(TenantRepository::class, EloquentTenantRepository::class);

        $this->app->bind(TenantResolver::class, function ($app): TenantResolver {
            $repository = $app->make(TenantRepository::class);
            $mode = (string) config('tenancy.mode', 'path');

            return match ($mode) {
                'subdomain' => new SubdomainTenantResolver(
                    tenants: $repository,
                    baseDomain: (string) config('tenancy.base_domain'),
                    reservedSubdomains: (array) config('tenancy.reserved_subdomains', []),
                ),
                'single' => new SingleTenantResolver(
                    tenants: $repository,
                    defaultSlug: Slug::fromString((string) config('tenancy.default_slug')),
                ),
                default => new PathTenantResolver(
                    tenants: $repository,
                    prefix: (string) config('tenancy.path_prefix', 't'),
                ),
            };
        });
    }
}
```

Register `App\Providers\TenancyServiceProvider::class` in `bootstrap/providers.php`.

- [ ] **Step 2: Write feature test `tests/Feature/Tenancy/ResolveTenantMiddlewareTest.php`**

```php
<?php

declare(strict_types=1);

use CeliaCity\Shared\Domain\ValueObject\EmailAddress;
use CeliaCity\Shared\Domain\ValueObject\Slug;
use CeliaCity\Shared\Domain\ValueObject\TenantId;
use CeliaCity\Tenancy\Domain\Tenant;
use CeliaCity\Tenancy\Domain\TenantRepository;
use CeliaCity\Tenancy\Domain\TenantSettings;
use CeliaCity\Tenancy\Domain\TenantStatus;
use CeliaCity\Tenancy\Domain\ThemeKey;
use CeliaCity\Tenancy\Infrastructure\Context\TenantContext;
use CeliaCity\Tenancy\Infrastructure\Http\Middleware\ResolveTenantMiddleware;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    Route::middleware(ResolveTenantMiddleware::class.':required')
        ->get('/t/{tenant}/_probe', fn (TenantContext $ctx) => response()->json(['slug' => $ctx->require()->slug->value()]));
});

it('binds active tenant and clears context after request', function (): void {
    config()->set('tenancy.mode', 'path');

    app(TenantRepository::class)->save(new Tenant(
        id: TenantId::fromString('01950f4c-8d12-7b22-a3e1-1d09f34a0099'),
        slug: Slug::fromString('macael'),
        customDomain: null,
        name: 'Macael',
        tagline: 'Villa del Mármol',
        status: TenantStatus::Active,
        theme: ThemeKey::Atlas,
        settings: new TenantSettings(
            shortDescription: 'Corta',
            longDescription: 'Larga',
            history: 'Historia',
            contactEmail: EmailAddress::fromString('info@macael.example'),
            mapCenterLat: 37.3327,
            mapCenterLng: -2.3047,
        ),
    ));

    $this->get('/t/macael/_probe')
        ->assertOk()
        ->assertJson(['slug' => 'macael']);

    expect(app(TenantContext::class)->current())->toBeNull();
});

it('returns 404 when tenant does not exist', function (): void {
    config()->set('tenancy.mode', 'path');

    $this->get('/t/inexistente/_probe')->assertNotFound();
});
```

- [ ] **Step 3: Run migrations + feature tests**

Run:
```powershell
docker compose exec app php artisan migrate --force
docker compose exec app ./vendor/bin/pest tests/Feature/Tenancy/ResolveTenantMiddlewareTest.php
```
Expected: PASS.

- [ ] **Step 4: Commit Tenancy persistence & middleware**

```powershell
git add database/migrations config/tenancy.php src/Tenancy app/Providers/TenancyServiceProvider.php bootstrap/providers.php tests/Feature/Tenancy
git commit -m "feat(tenancy): add PostgreSQL tenants schema, Eloquent repository and middleware"
```

---

### Task 7: Add Pest Architecture Tests & Run Full Quality Gate

**Files:**
- Create: `tests/Arch/ArchitectureTest.php`

- [ ] **Step 1: Write `tests/Arch/ArchitectureTest.php`**

```php
<?php

declare(strict_types=1);

arch('domain layer stays framework-agnostic')
    ->expect('CeliaCity\*\Domain')
    ->not->toUse([
        'Illuminate',
        'Inertia',
        'Laravel',
        'Symfony\Component\HttpFoundation',
    ]);

arch('domain never depends on application or infrastructure')
    ->expect('CeliaCity\*\Domain')
    ->not->toUse([
        'CeliaCity\*\Application',
        'CeliaCity\*\Infrastructure',
    ]);

arch('application never depends on infrastructure')
    ->expect('CeliaCity\*\Application')
    ->not->toUse('CeliaCity\*\Infrastructure');

arch('strict types declared across src')
    ->expect('CeliaCity')
    ->toUseStrictTypes();
```

- [ ] **Step 2: Run full backend quality gate (`make ci`: Pint + PHPStan lvl 8 + Pest)**

Run: `docker compose exec app sh -c "./vendor/bin/pint --test && ./vendor/bin/phpstan analyse --memory-limit=512M && ./vendor/bin/pest"`
Expected: 0 style issues, 0 PHPStan errors at level 8, all unit/arch/feature tests PASS.

- [ ] **Step 3: Commit architecture tests**

```powershell
git add tests/Arch/ArchitectureTest.php
git commit -m "test(arch): enforce DDD layer boundaries and strict types"
```
