# Deployment

## VPS (Ubuntu + Nginx + PHP-FPM 8.3 + MySQL 8)
1. `git clone` → `cd backend && composer install --no-dev --optimize-autoloader`
2. `.env`: `APP_ENV=production`, `APP_DEBUG=false`, `APP_URL=https://your-domain`, MySQL credentials. Timezone stays `UTC` (dates shown in Asia/Gaza).
3. `php artisan key:generate && php artisan migrate --force`
4. Roles and the first admin: `php artisan db:seed --class=RolesSeeder`, then `php artisan tinker` → create a user and `assignRole('admin')`. Do **not** run the demo seeder in production.
5. `php artisan filament:assets && php artisan optimize`
6. Nginx root → `backend/public`; HTTPS with Let's Encrypt (certbot).
7. **Scheduler (required for batches, expiry and phone notifications):** cron `* * * * * cd /path/backend && php artisan schedule:run >> /dev/null 2>&1`
8. Queue: phone notifications are queued (four tries). The scheduler above empties the queue every minute, so no separate worker is needed; for no delay run `php artisan queue:work` under Supervisor. Firebase setup: `docs/PUSH.ar.md`, check with `php artisan push:test {phone}`.
9. **OTP in production:** `OtpService` stops returning the code when `APP_ENV=production`, but the bundled `LogOtpSender` does not send SMS. Bind a real `App\Auth\OtpSender` (SMS gateway) in `AppServiceProvider` before opening the app to donors.
10. **Settings:** review the waiting periods in «الإعدادات» with the partner blood banks (local standards may require 84–120 days for whole blood).
11. Backups: nightly `mysqldump`, keep 14 copies off-server.

## Shared hosting
Works for the dashboard and API (domain → `backend/public`, cron for the scheduler). No long-running process is needed.

## Mobile release
`flutter build appbundle --dart-define=API_BASE_URL=https://your-domain/api/v1` with your own keystore in `android/key.properties` (never committed). See `docs/PLAY_STORE.md`.

لم تُجرَّب هذه الخطوات على خادم حقيقي في بيئة البناء.
