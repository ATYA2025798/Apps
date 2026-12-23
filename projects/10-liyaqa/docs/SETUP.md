# Setup — local development

## Requirements
PHP 8.3+ (pdo_sqlite or pdo_mysql, mbstring, intl, gd), Composer 2, Flutter 3.50 stable. Docker optional.

## Backend (SQLite — what the build environment used)
```bash
cd backend
cp .env.example .env
# edit .env: DB_CONNECTION=sqlite and comment out DB_HOST / DB_DATABASE (Laravel then uses database/database.sqlite)
composer install
php artisan key:generate
touch database/database.sqlite
php artisan migrate --seed        # 2 sections, 4 plans, 250 members, ~3 months of check-ins (~8 s)
php artisan filament:assets
php artisan serve                 # http://localhost:8000/admin
php artisan schedule:work         # optional: liyaqa:daily at 00:05 Gaza + no-shows every 15 min + phone notifications every minute
```
The seeder builds dates relative to "today"; re-run `php artisan migrate:fresh --seed` for fresh demo data.

## Backend (Docker, MySQL 8)
```bash
cd backend && cp .env.example .env
docker compose up -d             # app (php artisan serve), queue, scheduler, mysql, mailpit
docker compose exec app php artisan key:generate
docker compose exec app php artisan migrate --seed
```
لم يُجرب Docker في بيئة البناء (لا يوجد Docker daemon).

## Useful commands
| Command | What |
|---|---|
| `php artisan liyaqa:daily` | expire / freeze / unfreeze subscriptions, generate 14 days of class sessions, mark no-shows, renewal reminders — scheduled daily 00:05 Asia/Gaza |
| `php artisan scramble:export --path=../docs/openapi.json` | regenerate the OpenAPI file (`/docs/api` serves the UI in local env) |
| `php artisan test` | 172 Pest tests (SQLite in memory, fixed clock Saturday 2026-12-19 10:00 Gaza) |
| `vendor/bin/pint --test` | code style |

## Demo accounts (password `password`)
0590000001 admin · 0590000002 reception · 0590000003 trainer (كابتن سامي، 12 trainees) · 0590000004 member (men's section) · 0590000005 member (women's section, plan with 8 class credits).
Other trainers: 0597000010 … 0597000014.

## Mobile
```bash
cd mobile
flutter pub get
flutter run --dart-define=API_BASE_URL=http://10.0.2.2:8000/api/v1   # Android emulator → host
flutter analyze && flutter test
flutter test test_screens --update-goldens                          # regenerate the README app screenshots
```
On a real phone use the computer's LAN IP (e.g. `http://192.168.1.20:8000/api/v1`) and `php artisan serve --host 0.0.0.0`.
The reception phone must use the gym's timezone (Asia/Gaza): the offline door rule compares dates and opening hours in the device's local time.

## Fonts for PDFs
`resources/fonts/CairoPdf-*.ttf` are Cairo with the GDEF *MarkGlyphSets* table removed (mPDF cannot read it). If you change them, delete `storage/app/mpdf` (mPDF font cache).
