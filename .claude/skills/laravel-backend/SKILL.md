---
name: laravel-backend
description: Build the Laravel 13 backend for one app - models, migrations, business-rule services, policies, Filament 5 dashboard, REST API with Sanctum, seeders and Pest tests. Use in phases P2-P4 of build-next-app.
---

# Laravel backend (P2–P4)

Location: `projects/NN-slug/backend/`. Follow `docs/STANDARDS.md` for versions and conventions.

## Setup
```bash
composer create-project laravel/laravel backend   # Laravel 13
composer require filament/filament:"^5.0" laravel/sanctum spatie/laravel-permission spatie/laravel-activitylog
composer require --dev pestphp/pest pestphp/pest-plugin-laravel larastan/larastan
php artisan filament:install --panels
```
- `config/app.php`: `locale=ar`, `fallback_locale=en`, `timezone=UTC`; display timezone `Asia/Gaza` via a helper.
- `lang/ar` + `lang/en` for every label, enum and validation message.
- `docker-compose.yml` (php-fpm/nginx or `php artisan serve`, mysql 8, mailpit; reverb if needed) and `.env.example`.

## P2 — Domain
1. **Enums** (backed, with `label()` in Arabic/English and `color()` for Filament badges) for every status in the spec.
2. **Migrations** exactly per the spec's data model: FKs with constraints, indexes on FK + status + date columns, unique indexes for business uniqueness (e.g. one claim per household per batch), `client_uuid` unique where the mobile app creates records.
3. **Models**: `$fillable`, casts (enums, `encrypted` for secrets like lock codes, `decimal`/int money), relationships, scopes, SoftDeletes, LogsActivity.
4. **Services / Actions** (`app/Actions/...`) hold every business rule from the spec ("قواعد العمل"). Controllers and Filament resources call actions; no business logic in controllers.
5. **Policies** for every model + roles/permissions seeder (spatie). Scope queries by ownership (agent sees only assigned records, sponsor only his own, etc.).
6. **Seeders/Factories**: volumes from the spec §7, fictional Arabic data, realistic distributions and dates spread over the period. `DemoUsersSeeder` creates one login per role with password `password` (documented in README).

## P3 — Filament dashboard
- One Resource per main entity: table (searchable, filters by status/date, badges via enum colors, bulk actions where useful), form (sections, Arabic labels, validation mirrors the API), infolist view page.
- **Dashboard widgets** exactly as listed in the spec §5 (StatsOverview + charts + "needs attention" tables).
- Custom pages for special screens (review queues, kanban, live boards, TV display) — use Livewire components inside Filament pages; polling `wire:poll` as fallback for realtime.
- RTL is automatic for `ar`; verify tables and forms visually if a browser is available.
- Navigation groups in Arabic, icons from Heroicons, consistent order.

## P4 — API + tests
- `routes/api.php` under `v1`, `auth:sanctum`, rate limiting.
- FormRequests for validation, API Resources for output, `updated_since` + pagination on lists, idempotent create endpoints keyed by `client_uuid` (return the existing record with 200 on repeat).
- Batch sync endpoints accept arrays and return per-item results `{client_uuid, status, id, error}`.
- **Tests (Pest):**
  - Unit: every rule in "قواعد العمل" (edge cases included).
  - Feature: auth, each endpoint happy path + validation failure + authorization failure (other user's data → 403/404), idempotency.
  - Policy tests per role.
  - Acceptance criteria from the spec §8 each map to at least one test; name tests after them.
- Generate API docs: `dedoc/scramble` (OpenAPI at `/docs/api`) and export `docs/openapi.json` into the project docs folder.

## Public pages
Blade + Tailwind using brand tokens, mobile-first, RTL, no login (token links). Keep them light (< 100KB excluding media) for weak connections.
