# Setup — local development

## Requirements
PHP 8.3+ (pdo_sqlite or pdo_mysql, mbstring, intl, zip, gd), Composer 2, Flutter 3.50 stable. Docker optional.

## Backend (SQLite, fastest — what the build environment used)
```bash
cd backend
cp .env.example .env
# edit .env: DB_CONNECTION=sqlite, DB_DATABASE=/absolute/path/to/backend/database/database.sqlite
composer install
php artisan key:generate
touch database/database.sqlite
php artisan migrate --seed        # demo shop: 250 products, 60 customers, 90 days of sales (~4 s)
php artisan filament:assets
php artisan storage:link          # product images
php artisan serve                 # http://localhost:8000/admin
```

## Backend (Docker, MySQL 8)
```bash
cd backend && cp .env.example .env
docker compose up -d
docker compose exec app php artisan key:generate
docker compose exec app php artisan migrate --seed
```
لم يُجرب Docker في بيئة البناء (لا يوجد Docker daemon).

## Environment variables (besides Laravel's)
| Variable | Default | Meaning |
|---|---|---|
| `DUKKANI_DEFAULT_CREDIT_LIMIT` | `30000` | credit limit (agorot) for customers a cashier adds from the app |

## Useful commands
| Command | What |
|---|---|
| `php artisan test` | 109 Pest tests (SQLite in memory) |
| `php artisan test --parallel` | same, faster |
| `vendor/bin/pint --test` | code style |
| `php artisan scramble:export --path=../docs/openapi.json` | regenerate the OpenAPI file |
| `php artisan migrate:fresh --seed` | rebuild the demo data (dates are relative to today) |

## Demo accounts (password `password`)
0590000001 owner · 0590000002 cashier (evening) · 0590000003 cashier (morning). **Owner PIN `1234`.**
A customer's public statement link is on his page in the dashboard (`/s/{token}`).

## Mobile
```bash
cd mobile
flutter pub get
dart run build_runner build -d          # only after changing Drift tables (generated file is committed)
flutter run --dart-define=API_BASE_URL=http://10.0.2.2:8000/api/v1   # Android emulator → host
flutter analyze && flutter test
```
On a real phone use the computer's LAN IP (`http://192.168.1.20:8000/api/v1`) and `php artisan serve --host 0.0.0.0`.
The first sync after sign-in downloads the catalogue and customers; after that the till works offline.
`flutter build apk` was not run in the build environment (no Android SDK; dl.google.com / maven.google.com are not reachable from it).
