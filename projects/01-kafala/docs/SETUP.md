# Setup — كفالة (local development)

## Requirements
PHP 8.3+ (ext: pdo_sqlite or pdo_mysql, gd, intl, mbstring, zip), Composer 2, ffmpeg (optional: video duration/thumbnail and the seeded sample video), Flutter 3.50 stable for the mobile app.

## Backend — without Docker (verified in the build environment)
```bash
cd backend
cp .env.example .env          # set DB_CONNECTION=sqlite for the quickest start
composer install
php artisan key:generate
touch database/database.sqlite
php artisan migrate --seed    # roles, demo users, fictional demo data, sample video (if ffmpeg exists)
php artisan serve             # dashboard: http://localhost:8000/admin
```

## Backend — with Docker (not run in the build environment)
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
| `APP_URL` | Used to build share links (`/v/{token}`) and tus `Location` headers — must be the public URL |
| `APP_LOCALE=ar` | Arabic UI and messages by default |
| `DB_*` | MySQL 8 in Docker/production, SQLite for tests |
| `QUEUE_CONNECTION` | `database` in production (video processing, quarterly reports) |
Settings that the organisation changes at runtime (name, phone, WhatsApp template, link validity, video limit) are in the dashboard → الإعدادات → إعدادات الجمعية.

## Demo accounts (password `password`)
admin `0590000001` · officer `0590000002` · agent `0590000003` · agent 2 `0590000005` · sponsor `0590000004`.

## Tests
```bash
cd backend
./vendor/bin/pest                  # 131 tests / 499 assertions (≈10 s)
./vendor/bin/pest --group=slow     # only the 50MB tus acceptance test
./vendor/bin/pint --test           # code style
```
Larastan could not be installed in the build environment (Composer could not fetch phpstan/phpstan from GitHub through the build proxy: "Could not authenticate against github.com"); run `composer require --dev larastan/larastan` locally and `./vendor/bin/phpstan analyse --level=6 app`.

## Mobile
```bash
cd mobile
flutter pub get
dart run build_runner build        # only if you change Drift tables (generated file is committed)
flutter analyze                    # 0 issues
flutter test                       # 26 tests
flutter run --dart-define=API_BASE_URL=http://10.0.2.2:8000/api/v1   # Android emulator → host machine
```
On a real phone use your computer's LAN IP (`http://192.168.x.x:8000/api/v1`) and run `php artisan serve --host=0.0.0.0`. Debug builds allow plain HTTP; release builds require HTTPS.

Release build with your own keystore (never commit it):
```
# mobile/android/key.properties
storePassword=...
keyPassword=...
keyAlias=upload
storeFile=/absolute/path/to/upload-keystore.jks
```
`flutter build appbundle --release --dart-define=API_BASE_URL=https://your-domain/api/v1`

`flutter build apk` was **not** run in the build environment: the Android SDK could not be downloaded (`dl.google.com` refused).
