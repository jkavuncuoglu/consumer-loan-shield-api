# Project Development Guidelines (Loan Shield Car API)

This document captures project-specific knowledge to accelerate development, testing, and debugging for advanced contributors.

## 1) Build and Configuration

This repo is a Laravel 12 + Vue 3 (Vite) monolith with Inertia. PHP 8.4 is required. Vendor deps are committed for convenience but keep Composer authoritative.

Recommended local toolchain:

- PHP 8.4 with extensions: pdo_sqlite, mbstring, openssl, tokenizer, xml, gd (for image processing), fileinfo
- Node.js 20+ (for Vite)
- SQLite3 (default local DB), or Docker (Laravel Sail) for MySQL/Redis

Environment:

- .env should exist (Composer post-root hook copies from .env.example if missing). For quick local dev:
    - DB_CONNECTION=sqlite
    - DB_DATABASE=database/database.sqlite (file exists in repo; Composer post-create hook creates it if missing)
    - QUEUE_CONNECTION=database or sync (for local)
    - MAIL_MAILER=log or mailpit (if running Sail)
    - BROADCAST_DRIVER=reverb or log

Composer scripts of interest (composer.json):

- composer dev: Runs server, queue listener, Laravel Pail logs, and Vite concurrently.
- composer dev:ssr: Same as dev but runs Inertia SSR build + server.
- composer test: Clears config and runs php artisan test.

Frontend:

- npm ci
- npm run dev (Vite) or npm run build (production)
- Tailwind v4 is configured (tailwind.config.js) with @tailwindcss/vite and Prettier plugins.

Docker (Laravel Sail):

- docker-compose.yml provides services: laravel.test, mysql, redis, mailpit, soketi (Pusher-compatible server)
- Typical flow:
    - cp .env.example .env (first time) and set SAIL_XDEBUG_MODE=off unless needed
    - ./vendor/bin/sail up -d
    - ./vendor/bin/sail php artisan migrate --seed
    - ./vendor/bin/sail npm run dev (or use composer dev via host)
- Ports: APP_PORT (default 80), VITE_PORT (default 5173), Redis 6379, Mailpit 8025, Soketi 6001/9601

## 2) Testing

Test runner:

- php artisan test (preferred) or ./vendor/bin/phpunit
- phpunit.xml defines two suites: Unit (tests/Unit) and Feature (tests/Feature). The configuration forces APP_ENV=testing and uses sqlite by default. Note: phpunit.xml sets DB_DATABASE=testing which may not exist as a file. For Feature tests that hit the DB, you should either:
    - export DB_DATABASE=database/database.sqlite before running tests, or
    - update your local phpunit.xml to DB_DATABASE=:memory: (fast, ephemeral) and ensure migrations run per test via RefreshDatabase, or
    - run tests inside Sail where MySQL is available and .env.testing is configured for mysql.

Quick DB setup for Feature tests (SQLite):

- touch database/database.sqlite (usually already present)
- php artisan migrate:fresh --seed

Selective running:

- php artisan test --testsuite=Unit
- php artisan test --filter=CarValueEstimatorTest
- ./vendor/bin/phpunit --testsuite=Feature --filter=DashboardTest

Adding tests:

- Unit tests that don’t require Laravel can extend PHPUnit\Framework\TestCase to avoid app boot overhead.
- Laravel-aware tests should extend Tests\TestCase and optionally use RefreshDatabase or DatabaseTransactions.
- Prefer factories and seeders; avoid hard-coding IDs.

Example: Creating and running a minimal Unit test (no framework boot). This is a good template for quick smoke checks while you work.

File: tests/Unit/SanityTest.php

```php
<?php

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;

class SanityTest extends TestCase
{
    public function test_basic_math_addition()
    {
        $this->assertSame(2, 1 + 1);
    }

    public function test_string_contains()
    {
        $this->assertStringContainsString('car', 'loan-shield car api');
    }
}
```

Run only this test:

- ./vendor/bin/phpunit --testsuite=Unit --filter=Sanity

This isolates execution from the heavier Feature suite and the database.

Notes about existing tests:

- Feature tests interact with authentication flows, dashboards, settings, and the car value estimator domain. They expect a migrated DB and sometimes seeded users/roles. If you see DBExceptions, ensure migrations/seeding and correct DB_DATABASE for sqlite.

## 3) Development Notes and Conventions

Domain-driven design (DDD):

- See .junie/rules/\* for house rules on mapping DDD to Laravel and Vue components.
    - .junie/rules/ddd-global.md: Overall principles and ubiquitous language
    - .junie/rules/ddd-laravel-mapping.md: Controllers vs Use Cases, Service boundaries
    - .junie/rules/ddd-refactor-controller-to-usecase.md: Migration guidance
    - .junie/rules/vue-ddd-components.md: View-model boundaries and UI composition
    - .junie/rules/ddd-checklist.md: PR checklist

Back-end:

- App domain: app/Domains/Cars/\* (e.g., CarValueEstimatorService, ValueProviders like MarketCheckProvider). External integrations should be behind clear provider interfaces and fail gracefully; add contract tests where possible.
- Keep controllers thin; prefer application services/use-cases. Leverage dependency injection and typed return DTOs.
- For external HTTP, prefer Laravel HTTP client with fakes in tests. Avoid hitting the network in Feature tests.
- Queues default to sync in testing; in dev you can switch to database or redis + Horizon.

Front-end (Inertia + Vue 3):

- resources/js/layouts and pages/website contain the main app structure. PageLayout.vue and PageHeaderLayout.vue are common wrappers.
- Use Ziggy for route names in Vue; ensure vite plugin is configured and the Ziggy route helper is imported where needed.
- Tailwind v4: Prefer utility classes, organize with Prettier + plugin. Run npm run format before committing UI-heavy PRs.

Vite/SSR:

- For SSR testing: npm run build:ssr then composer dev:ssr. Avoid mixing dev and SSR modes in the same terminal. Ensure APP_URL and VITE_URL align when testing SSR hydration.

Performance and debugging:

- Laravel Pail is available for structured logs (composer dev runs it). Use context() for domain events.
- Pulse and Telescope entries are disabled in testing via phpunit.xml. Enable locally via .env when investigating.

CI friendliness:

- Prefer in-memory SQLite for unit-like feature tests: set DB_CONNECTION=sqlite and DB_DATABASE=:memory:. Ensure migrations do not rely on non-sqlite features.
- If a test relies on MySQL specifics (JSON search, strict modes), mark it accordingly and include Sail-based CI step notes in the PR.

## 4) Verified Test Example (Executed Locally)

To demonstrate the flow, we created tests/Unit/SanityTest.php (shown above) and executed:

- ./vendor/bin/phpunit --testsuite=Unit --filter=Sanity

Result:

- OK (2 tests, 2 assertions)

We removed the example test file after verification to keep the repo clean. You can re-create it using the snippet when needed.

## 5) Common Pitfalls

- Running the full Feature suite without DB configured will fail. Always set DB_DATABASE to a real sqlite file or use Sail MySQL and run migrations/seeders.
- When writing tests that hit HTTP routes, ensure the route exists for the landing page ('/') to satisfy ExampleTest, or adjust/skip accordingly.
- If Vite HMR fails inside Sail, expose VITE_PORT and set VITE_HOST=0.0.0.0 in .env. Access via http://localhost:5173.

## 6) Useful Commands Cheat Sheet

- composer install
- php artisan key:generate
- php artisan serve
- php artisan migrate --seed
- php artisan test --testsuite=Unit
- ./vendor/bin/phpunit --testsuite=Unit --filter=YourTest
- npm ci && npm run dev
- ./vendor/bin/sail up -d && ./vendor/bin/sail php artisan migrate --seed
