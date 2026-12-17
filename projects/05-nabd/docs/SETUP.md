# Setup — local development

## Requirements
PHP 8.3+ (pdo_sqlite or pdo_mysql, mbstring, intl), Composer 2, Flutter 3.50 stable. Docker optional.

## Backend (SQLite — what the build environment used)
```bash
cd backend
cp .env.example .env
# edit .env: DB_CONNECTION=sqlite, DB_DATABASE=/absolute/path/to/backend/database/database.sqlite
composer install
php artisan key:generate
touch database/database.sqlite
php artisan migrate --seed        # 5 hospitals, 300 donors, 40 requests (~2 s)
php artisan filament:assets
php artisan serve                 # http://localhost:8000/admin
php artisan schedule:work         # runs nabd:tick every minute (next donor batches, expiry)
```

## Backend (Docker, MySQL 8)
```bash
cd backend && cp .env.example .env
docker compose up -d
docker compose exec app php artisan key:generate
docker compose exec app php artisan migrate --seed
```
لم يُجرب Docker في بيئة البناء (لا يوجد Docker daemon).

## Useful commands
| Command | What |
|---|---|
| `php artisan nabd:tick` | expire overdue requests and notify the next batch of donors (scheduled every minute) |
| `php artisan scramble:export --path=../docs/openapi.json` | regenerate the OpenAPI file |
| `php artisan test` | 291 Pest tests (SQLite in memory) |
| `vendor/bin/pint --test` | code style |

## Demo accounts (password `password`)
0590000001 admin · 0590000002 staff of «مستشفى الأمل التجريبي» (verified) · 0590000003–0590000005 other verified hospitals · 0590000006 staff of the **unverified** hospital · 0599000001 donor (app, OTP `123456`, O+, Gaza, eligible). All seed data is fictional.

## Mobile
```bash
cd mobile
flutter pub get
flutter run --dart-define=API_BASE_URL=http://10.0.2.2:8000/api/v1   # Android emulator → host
flutter analyze && flutter test
```
On a real phone use the computer's LAN IP and `php artisan serve --host 0.0.0.0`.
