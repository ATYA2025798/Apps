# Setup — local development

## Requirements
PHP 8.3+ (pdo_sqlite or pdo_mysql, mbstring, gd), Composer 2, Flutter 3.50 stable. Docker optional.

## Backend (SQLite, fastest)
```bash
cd backend
cp .env.example .env
# set DB_CONNECTION=sqlite and DB_DATABASE=/absolute/path/to/backend/database/database.sqlite
composer install
php artisan key:generate
touch database/database.sqlite
php artisan migrate --seed        # imports Quran metadata, then demo data (~45 s)
php artisan filament:assets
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

## Useful commands
| Command | What |
|---|---|
| `php artisan halaqat:import-quran` | (re)import 114 surahs + 604 pages from `database/data/quran-metadata.json` (safe to re-run) |
| `php artisan halaqat:refresh-due` | flag memorized pages whose due date arrived as `review_due` (scheduled daily 00:10 Asia/Gaza) |
| `php artisan scramble:export --path=../docs/openapi.json` | regenerate the OpenAPI file |
| `php artisan test` | 120 Pest tests (SQLite in memory) |
| `vendor/bin/pint --test` | code style |

## Demo accounts (password `password`)
0590000001 admin · 0590000002 center manager (مركز النور) · 0590000006 center manager (مركز الهدى) · 0590000003 supervisor · 0590000004 teacher (حلقة أبي بكر الصديق) · 0590000005 parent (two children in that circle). Other teachers: 0591000011…0591000015; parents 0592000001…

## Mobile
```bash
cd mobile
flutter pub get
dart run build_runner build --delete-conflicting-outputs   # only after changing Drift tables
flutter run --dart-define=API_BASE_URL=http://10.0.2.2:8000/api/v1   # Android emulator → host
flutter test
```
On a real phone use the computer's LAN IP, e.g. `http://192.168.1.20:8000/api/v1`, and run `php artisan serve --host 0.0.0.0`.
