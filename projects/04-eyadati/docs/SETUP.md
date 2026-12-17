# Setup — local development

## Requirements
PHP 8.3+ (pdo_sqlite or pdo_mysql, mbstring, intl), Composer 2, Flutter 3.50 stable. Docker optional.

## Backend (SQLite, fastest — what the build environment used)
```bash
cd backend
cp .env.example .env
# edit .env: DB_CONNECTION=sqlite, DB_DATABASE=/absolute/path/to/backend/database/database.sqlite
#            BROADCAST_CONNECTION=null   (no Reverb → every client polls every 15 s)
composer install
php artisan key:generate
touch database/database.sqlite
php artisan migrate --seed        # demo clinic, 3 doctors, 201 patients, 30 days of history, a live queue today (~5 s)
php artisan filament:assets
php artisan serve                 # http://localhost:8000/admin
php artisan schedule:work         # optional: auto-skip no-shows every minute
```

## Realtime (Reverb)
```bash
# .env: BROADCAST_CONNECTION=reverb, REVERB_HOST=127.0.0.1, REVERB_CLIENT_HOST=localhost (Android emulator: 10.0.2.2)
php artisan reverb:start --host=0.0.0.0 --port=8080
```
The TV page shows «مباشر» when the socket is subscribed and «تحديث دوري» when it falls back to polling.
لم يُشغَّل خادم Reverb فعلياً في بيئة البناء؛ البث مُختبر بـ`Event::fake` ومسار الـpolling مختبر بطلبات HTTP، وعميل الـWebSocket في Flutter مختبر بقناة وهمية.

## Backend (Docker, MySQL 8 + Reverb)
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
| `php artisan eyadati:housekeeping` | skip called patients who did not come in (no-show timeout) and mark past unattended bookings as no-show — scheduled every minute |
| `php artisan scramble:export --path=../docs/openapi.json` | regenerate the OpenAPI file |
| `php artisan test` | 102 Pest tests (SQLite in memory) |
| `vendor/bin/pint --test` | code style |

## Demo accounts (password `password`)
0590000001 clinic admin · 0590000002 reception · 0590000003 doctor (د. سامي الحلبي) · 0590000011 / 0590000012 other doctors · 0590000004 patient (app: OTP `123456`; has a ticket in today's queue).
Public pages: `/book/shifa-demo` · `/display/shifa-demo?key=demo-display-key-change-me-000001`.
The demo "today" queue is built relative to the time you run the seeder; re-run `php artisan migrate:fresh --seed` to get a fresh live queue.

## Mobile
```bash
cd mobile
flutter pub get
flutter run --dart-define=API_BASE_URL=http://10.0.2.2:8000/api/v1   # Android emulator → host
flutter analyze && flutter test
```
On a real phone use the computer's LAN IP, e.g. `http://192.168.1.20:8000/api/v1`, and run `php artisan serve --host 0.0.0.0` (and set `REVERB_CLIENT_HOST` to that IP).
