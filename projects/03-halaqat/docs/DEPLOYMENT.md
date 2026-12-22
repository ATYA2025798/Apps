# Deployment

## VPS (Ubuntu + Nginx + PHP-FPM 8.3 + MySQL 8)
1. `git clone` → `cd backend && composer install --no-dev --optimize-autoloader`
2. `.env`: `APP_ENV=production`, `APP_DEBUG=false`, `APP_URL=https://your-domain`, MySQL credentials, `APP_TIMEZONE` stays `UTC` (display uses Asia/Gaza).
3. `php artisan key:generate && php artisan migrate --force && php artisan halaqat:import-quran`
4. First admin: `php artisan tinker` → create a user with role `admin` (or run `RolesSeeder` then create via tinker). Do **not** run the demo seeder in production.
5. `php artisan filament:assets && php artisan optimize && php artisan storage:link`
6. Nginx root → `backend/public`; HTTPS with Let's Encrypt (certbot).
7. Scheduler (needed for `halaqat:refresh-due` and phone notifications): cron `* * * * * cd /path/backend && php artisan schedule:run >> /dev/null 2>&1`
8. Queue: phone notifications are queued (four tries). The scheduler above empties the queue every minute, so no separate worker is needed; for no delay run `php artisan queue:work` under Supervisor. Firebase setup: `docs/PUSH.ar.md`, check with `php artisan push:test {phone}`.
9. Backups: nightly `mysqldump` of the database (it holds all recitation history) + keep 14 copies off-server.

## Shared hosting
Upload, point the domain to `backend/public`, run migrations via SSH if available, add the cron for the scheduler. PHP 8.3 with `pdo_mysql`, `mbstring`, `gd` is required (mPDF).

## Mobile release
`flutter build appbundle --dart-define=API_BASE_URL=https://your-domain/api/v1` with your own keystore in `android/key.properties` (never committed). See `docs/PLAY_STORE.md`.

لم تُجرَّب هذه الخطوات على خادم حقيقي في بيئة البناء.
