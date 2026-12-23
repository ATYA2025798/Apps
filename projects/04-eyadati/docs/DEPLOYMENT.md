# Deployment

## VPS (Ubuntu + Nginx + PHP-FPM 8.3 + MySQL 8)
1. `git clone` → `cd backend && composer install --no-dev --optimize-autoloader`
2. `.env`: `APP_ENV=production`, `APP_DEBUG=false`, `APP_URL=https://your-domain`, MySQL credentials. Timezone stays `UTC` (business dates use Asia/Gaza).
3. `php artisan key:generate && php artisan migrate --force`
4. Roles + first clinic and admin: `php artisan db:seed --class=RolesSeeder`, then `php artisan tinker` → create the `clinics` row and a user with role `clinic_admin` and its `clinic_id`. Do **not** run the demo seeder in production.
5. `php artisan filament:assets && php artisan optimize`
6. Nginx root → `backend/public`; HTTPS with Let's Encrypt (certbot).
7. **Scheduler** (needed for the 10-minute no-show rule and for phone notifications): cron `* * * * * cd /path/backend && php artisan schedule:run >> /dev/null 2>&1`
8. **Reverb** under Supervisor: `php artisan reverb:start --host=0.0.0.0 --port=8080`, proxied by Nginx at `wss://your-domain/app` (see the Laravel 13 Reverb docs for the Nginx block). Set `REVERB_*` and `REVERB_CLIENT_HOST=your-domain`, `REVERB_CLIENT_PORT=443`, `REVERB_CLIENT_SCHEME=https`. If Reverb is down, the TV and apps keep working by polling every 15 s.
   Phone notifications are queued (four tries). The scheduler above empties the queue every minute, so no separate worker is needed; for no delay run `php artisan queue:work` under Supervisor. Firebase setup: `docs/PUSH.ar.md`, check with `php artisan push:test {phone}`.
9. **OTP in production**: `OtpService` stops returning the code when `APP_ENV=production`, but the bundled `LogOtpSender` does not send SMS. Bind a real `App\Auth\OtpSender` (SMS gateway) in `AppServiceProvider` before opening the app to patients.
10. Backups: nightly `mysqldump`, keep 14 copies off-server.
11. Change the TV display key from «إعدادات العيادة ← تغيير مفتاح الشاشة» and open the new link on the TV.

## Shared hosting
Possible for the dashboard and API (point the domain to `backend/public`, cron for the scheduler) but Reverb needs a long-running process: use `BROADCAST_CONNECTION=null` and rely on polling.

## Mobile release
`flutter build appbundle --dart-define=API_BASE_URL=https://your-domain/api/v1` with your own keystore in `android/key.properties` (never committed). See `docs/PLAY_STORE.md`.

لم تُجرَّب هذه الخطوات على خادم حقيقي في بيئة البناء.
