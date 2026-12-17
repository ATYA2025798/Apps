# Setup — local development

## Requirements
PHP 8.3+ (pdo_sqlite or pdo_mysql, mbstring, intl, gd), Composer 2, Flutter 3.50 stable. Docker optional.

## Backend (SQLite — what the build environment used)
```bash
cd backend
cp .env.example .env
# edit .env: DB_CONNECTION=sqlite, DB_DATABASE=/absolute/path/to/backend/database/database.sqlite
composer install
php artisan key:generate
touch database/database.sqlite
php artisan migrate --seed        # 3 technicians, 120 customers, 300 tickets, 80 parts (~3 s)
php artisan filament:assets
php artisan storage:link
php artisan serve                 # dashboard http://localhost:8000/admin
```
Composer tip for slow networks: `composer config -g process-timeout 1800`.

## Shop settings (`.env`)
| Key | Meaning | Default |
|---|---|---|
| `SHOP_NAME`, `SHOP_PHONE`, `SHOP_ADDRESS`, `SHOP_HOURS` | printed on the receipt, the tracking page and WhatsApp messages | demo values |
| `WARRANTY_DAYS` | default warranty on delivery of a repaired device (0 = none) | 30 |
| `WARRANTY_COVERS` | default warranty wording | «القطع المستبدلة وأجرة إعادة تركيبها» |
Receipt terms, the "ready & uncollected" threshold (7 days) and the default promised time (48 h) are in `config/siyanati.php`.

## Backend (Docker, MySQL 8)
```bash
cd backend && cp .env.example .env
docker compose up -d
docker compose exec app php artisan key:generate
docker compose exec app php artisan migrate --seed
docker compose exec app php artisan filament:assets
```
لم يُجرب Docker في بيئة البناء (لا يوجد Docker daemon).

## Thermal printer (80 mm)
Open a ticket → **طباعة الإيصال** (or `/admin/tickets/{id}/receipt?print=1`). In the browser print dialog choose the thermal printer, paper 80 mm (or "Roll"), margins **None**, scale 100 %. The page is plain HTML with the bundled Arabic font, so the OS driver prints Arabic correctly on any ESC/POS printer that has a Windows/Linux driver. Not tested on a physical printer in the build environment.

## Useful commands
| Command | What |
|---|---|
| `php artisan test` | 122 Pest tests (SQLite in memory) |
| `vendor/bin/pint --test` | code style |
| `php artisan scramble:export --path=../docs/openapi.json` | regenerate the OpenAPI file |
| `php artisan migrate:fresh --seed` | reset the demo data |

## Demo accounts (password `password`)
0590000001 owner · 0590000002 reception · 0590000003 / 0590000004 / 0590000005 technicians (app).
A tracking link: open any ticket in the dashboard → «رابط التتبع».

## Mobile
```bash
cd mobile
flutter pub get
flutter run --dart-define=API_BASE_URL=http://10.0.2.2:8000/api/v1   # Android emulator → host
flutter analyze && flutter test
flutter test tool/screenshots/render_screens_test.dart --update-goldens   # re-render ../screenshots/app-*.png
```
On a real phone use the computer's LAN IP (`http://192.168.1.20:8000/api/v1`) and `php artisan serve --host 0.0.0.0`. Photo URLs are signed with `APP_URL`, so set `APP_URL` to the same address the phone uses.
Android emulator: the photos in the app load only when `APP_URL=http://10.0.2.2:8000` (the emulator cannot reach `localhost` of the computer); with that value open the dashboard at `http://127.0.0.1:8000` as usual, but its photo thumbnails point to 10.0.2.2 and will not load in the computer's browser — switch `APP_URL` back (`php artisan config:clear`) when you test the dashboard photos. See `docs/E2E_REPORT.ar.md`.
