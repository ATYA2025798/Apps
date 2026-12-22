# Setup — local development

## Requirements
PHP 8.3+ (pdo_sqlite or pdo_mysql, mbstring, intl, gd), Composer 2, Flutter 3.50 stable. Docker optional.

## Backend (SQLite — what the build environment used)
```bash
cd backend
cp .env.example .env
# edit .env: DB_CONNECTION=sqlite and delete the DB_HOST / DB_PORT / DB_DATABASE / DB_USERNAME / DB_PASSWORD lines
# (Laravel then uses database/database.sqlite)
composer install
php artisan key:generate
touch database/database.sqlite
php artisan migrate --seed        # 12 pharmacies, 300 medicines, ~1,700 lots, ~4,300 dispenses over 3 months (~8 s)
php artisan filament:assets
php artisan serve                 # http://localhost:8000/admin
php artisan schedule:work         # optional: dawai:expire-batches daily at 00:15 Asia/Gaza
```
The seeder builds expiry dates relative to "today"; run `php artisan migrate:fresh --seed` again for fresh demo data.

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
| `php artisan dawai:expire-batches` | write off expired lots (expire movement to zero, close their offers, cancel unshipped transfers) and send the 90/30-day warnings — scheduled daily 00:15 Asia/Gaza |
| `php artisan scramble:export --path=../docs/openapi.json` | regenerate the OpenAPI file (`/docs/api` serves the UI in local env) |
| `php artisan test` | 152 Pest tests (SQLite in memory) |
| `vendor/bin/pint --test` | code style |

## Demo accounts (password `password`)
0590000001 network admin · 0590000002 owner of the first pharmacy · 0590000003 pharmacist of the first pharmacy · 0590000004 patient.
Other pharmacies: owners `05911000NN`, pharmacists `05912000NN` (NN = 01…11).
The first pharmacy holds two lots named `FEFO-A` (expires in 45 days) and `FEFO-B` (400 days) of the same medicine, to see FEFO at the counter.

## Mobile
```bash
cd mobile
flutter pub get
flutter run --dart-define=API_BASE_URL=http://10.0.2.2:8000/api/v1   # Android emulator → host
flutter run -d chrome --dart-define=API_BASE_URL=http://localhost:8000/api/v1   # browser build
flutter analyze && flutter test
flutter test test_screens --update-goldens                          # regenerate the README app screenshots
```
On a real phone use the computer's LAN IP (e.g. `http://192.168.1.20:8000/api/v1`) and `php artisan serve --host 0.0.0.0`.
The pharmacy phone should use the pharmacy's timezone (Asia/Gaza): offline FEFO compares expiry dates with the device's local date.

## Fonts for PDFs
The Arabic invoice uses IBM Plex Sans Arabic from `public/fonts` (mPDF). If you change the font files, delete `storage/app/mpdf` (mPDF font cache).
