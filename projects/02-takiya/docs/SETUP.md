# Setup — تكية (local development)

## Requirements
PHP 8.3+ (ext: pdo_sqlite or pdo_mysql, gd, intl, mbstring, zip), Composer 2, Flutter 3.50 stable for the mobile app. No bcmath needed (quantities use integer thousandths).

## Backend — without Docker (verified in the build environment)
```bash
cd backend
cp .env.example .env          # set DB_CONNECTION=sqlite for the quickest start (comment DB_HOST/DB_DATABASE)
composer install
php artisan key:generate
touch database/database.sqlite
php artisan migrate --seed    # roles, demo users, 3 points, 400 households, 14 days of batches, 15 items, 10 donors
php artisan filament:assets
php artisan serve             # dashboard: http://localhost:8000/admin
```
Public demo report: `http://localhost:8000/r/demo-week-report-0000000000000001`.

## Backend — with Docker (not run in the build environment: no Docker daemon)
```bash
cd backend
cp .env.example .env          # DB_* already point to the mysql service
docker compose up --build     # app :8000 · queue worker · scheduler · mysql :3306 · mailpit :8025
docker compose exec app php artisan key:generate
docker compose exec app php artisan migrate --seed
```

## Environment variables (`.env.example`)
| Key | Purpose |
|---|---|
| `APP_URL` | Used to build public report links (`/r/{token}`) — must be the public URL |
| `APP_LOCALE=ar` | Arabic UI and messages by default (`Accept-Language: en` switches API messages) |
| `DB_*` | MySQL 8 in Docker/production, SQLite for tests |
| `FILESYSTEM_DISK` | Batch photos go to the `public` disk (`php artisan storage:link`) |

Runtime settings (organisation name, **portion rule** `3:1,6:2,*:3`, USD/JOD → ILS rates) are in the dashboard → الإدارة → الإعدادات.

## Demo accounts (password `password`)
| Role | Phone | Where |
|---|---|---|
| Admin | `0590000001` | dashboard |
| Kitchen manager | `0590000002` | dashboard |
| Distributor (points 1 + 2) | `0590000003` | app |
| Distributor 2 (points 1 + 3) | `0590000005` | app |
| Donor | `0590000004` | app |

## Tests
```bash
cd backend
php artisan test              # 113 tests / 402 assertions (≈6 s)
./vendor/bin/pint --test      # code style
```
Larastan was not installed (same build-proxy limitation as app 01: GitHub dist downloads are refused for phpstan). Locally: `composer require --dev larastan/larastan` then `./vendor/bin/phpstan analyse --level=6 app`.

Arabic PDF check (used during the build): `php artisan tinker --execute 'file_put_contents("cards.pdf", app(App\Services\Pdf\QrCardsPdf::class)->render(App\Models\Household::limit(8)->get()));'` then `pdftotext cards.pdf -` shows shaped Arabic text.

## Mobile
```bash
cd mobile
flutter pub get
dart run build_runner build       # only if you change Drift tables (generated file is committed)
flutter analyze                   # 0 issues
flutter test                      # 33 tests
flutter run --dart-define=API_BASE_URL=http://10.0.2.2:8000/api/v1   # Android emulator → host machine
```
On a real phone use your computer's LAN IP and `php artisan serve --host=0.0.0.0`. Release builds should use HTTPS.

Release build with your own keystore (never commit it):
```
# mobile/android/key.properties
storePassword=...
keyPassword=...
keyAlias=upload
storeFile=/absolute/path/to/upload-keystore.jks
```
`flutter build appbundle --release --dart-define=API_BASE_URL=https://your-domain/api/v1`

`flutter build apk` was **not** run in the build environment: no Android SDK (`dl.google.com` is refused there). The QR camera (`mobile_scanner`) therefore has not been tried on a real device.
