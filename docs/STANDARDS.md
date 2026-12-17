# STANDARDS — shared by all apps
Verified 2026-12-17. Re-check versions at the start of each app; if a newer stable exists, use it and note it in the PR.

## Stack
| Layer | Choice | Notes |
|------|--------|------|
| Backend | **Laravel 13** (PHP ≥ 8.3) | Released Mar 2026, bug fixes to Q3 2027 |
| Admin dashboard | **Filament 5** | Current stable (Livewire 4). Custom theme per app |
| Auth API | Laravel Sanctum (token) | |
| Roles | spatie/laravel-permission | Policies for every model |
| Audit | spatie/laravel-activitylog | |
| Tests | Pest | Feature tests for API + policies, Unit tests for business rules |
| Code style | Laravel Pint, Larastan level 6 | |
| PDF (Arabic) | mPDF (or spatie/browsershot if Chromium is available) | Must render Arabic ligatures correctly |
| Realtime | Laravel Reverb (only apps that need it: Eyadati, Wassel) | Always with polling fallback |
| Resumable upload | tus protocol (e.g. `webwizardsusa/laravel-tus`, Laravel 12/13 + Filament 5) | Kafala videos |
| DB | MySQL 8 (Docker) · SQLite for tests | |
| Mobile | **Flutter stable (3.50 / Dart 3.14 at time of writing)** | |
| Android | `targetSdk 36`, `minSdk 24` | Google Play requires API 36 for new apps since 31 Aug 2026 |
| State | Riverpod | |
| Routing | go_router | |
| HTTP | dio (+ interceptors for token, retry, logging) | |
| Local DB / offline | Drift (SQLite) with an **outbox table** pattern | Push local changes first, then pull; `client_uuid` on every created record; server endpoints idempotent |
| Secure storage | flutter_secure_storage | |
| i18n | flutter_localizations + ARB (ar default, en) | |

## Backend conventions
- Models/Controllers PascalCase, tables snake_case plural. SoftDeletes on business records.
- API: `/api/v1`, JSON:API-ish resources via Laravel API Resources, consistent error shape `{message, errors}`.
- Every list endpoint paginated + `updated_since` for sync.
- Phones: local stored `05XXXXXXXX`; international stored E.164 `+970...`. Validate both.
- Money: integer minor units (agorot/cents) + `currency` column (ILS/USD/JOD). Base currency ILS. Exchange rate snapshot stored on each transaction.
- Dates in UTC in DB, displayed in `Asia/Gaza`.
- **WhatsApp:** default is `wa.me` deep links with pre-filled Arabic text (free, user taps send). Put sending behind a `MessagingChannel` interface so a WhatsApp Cloud API driver can be added later (Meta charges per delivered message).
- Seeders: Arabic fictional names (Faker `ar_SA` + curated Palestinian-style names list), realistic distributions, a demo login per role printed in README.

## Flutter conventions
```
lib/
  core/ (theme, router, network, storage, l10n, widgets)
  features/<feature>/ (data: models, repositories · presentation: screens, widgets, providers)
  main.dart
```
- Theme generated from `brand/tokens.json` → `core/theme/app_theme.dart` (light + dark, Material 3).
- RTL default; every screen checked in both directions.
- Loading / empty / error / offline states on every screen.
- Base URL from `--dart-define=API_BASE_URL=`.
- `android/app/build.gradle(.kts)`: `applicationId com.atya.<slug>`, no signing config committed (read from `key.properties` if present, else debug).

## Quality bar (Definition of Done)
- `php artisan test` green · `./vendor/bin/pint --test` clean · `flutter analyze` 0 errors · `flutter test` green.
- All acceptance criteria in the spec ticked or explicitly explained in the PR.
- README AR+EN complete, screenshots folder present.

## Build environment (checked 2026-12-17)
Cloud workspace: PHP 8.3, Composer, Node 22 preinstalled. packagist, pub.dev and storage.googleapis.com (Flutter SDK) are now allowed — `composer create-project laravel/laravel` installed Laravel 13.48 successfully.
- Composer downloads are **slow** (several minutes): run `composer config -g process-timeout 1800` and give composer commands a 10-minute timeout; if a command times out, rerun `composer install` (it resumes).
- Install Flutter from the official tarball listed in `https://storage.googleapis.com/flutter_infra_release/releases/releases_linux.json` (stable), extract to `~/flutter`, add to PATH. Android SDK cmdline-tools may not be downloadable; if `flutter build apk` can't run, still run `flutter analyze` and `flutter test` and say so in the PR.
- Never retry a host the proxy refuses (403); note it and continue.
- **Composer can corrupt the repo's git config.** When a dist download times out, Composer falls back to `git clone` from source and can rewrite the *main* repo's `remote.origin.url` / `remote.origin.pushurl` and add a `composer` remote (seen 2026-12-17: pushes then go to github.com/livewire/livewire and are refused). Prefer `composer install --prefer-dist`, run only one composer process at a time, and before every push check `git remote -v`; fix with `git remote set-url origin https://github.com/ATYA2025798/Apps.git && git config --unset-all remote.origin.pushurl; git remote remove composer`.
