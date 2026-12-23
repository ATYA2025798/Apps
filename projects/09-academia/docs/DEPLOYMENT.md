# Deployment

## VPS (Ubuntu + Nginx + PHP-FPM 8.3 + MySQL 8)
1. `git clone` → `cd backend && composer install --no-dev --optimize-autoloader`
2. `.env`: `APP_ENV=production`, `APP_DEBUG=false`, `APP_URL=https://your-domain` (certificate QR codes and verify links use it — set it **before** issuing certificates), MySQL credentials, `ACADEMIA_NAME`. Timezone stays `UTC` (business dates use Asia/Gaza).
3. Optionally set `ACADEMIA_QR_SECRET` to a long random string (otherwise derived from `APP_KEY`).
4. `php artisan key:generate && php artisan migrate --force`
5. Roles + first admin: `php artisan db:seed --class=RolesSeeder`, then `php artisan tinker` → `User::create([...])->assignRole('admin')`. Do **not** run the demo seeder in production.
6. `php artisan filament:assets && php artisan storage:link && php artisan optimize`
7. Nginx root → `backend/public`; HTTPS with Let's Encrypt (certbot). HTTPS matters: the camera scan works over plain HTTP too, but tokens must not travel in clear text.
8. **Scheduler (needed for phone notifications):** `* * * * * cd /path/backend && php artisan schedule:run >> /dev/null 2>&1`. It looks for due reminders and empties the queue every minute,
   so no separate worker is needed; for no delay run `php artisan queue:work` under Supervisor. Firebase setup: `docs/PUSH.ar.md`, check with `php artisan push:test {phone}`.
9. Backups: nightly `mysqldump`, keep 14 copies off-server. Certificates are rendered on demand, so only the database needs backing up (plus `storage/app/public` for course images).
10. Hall screens: any browser signed in as the trainer (or admin) can open `/live/{session}`; a cheap TV stick or an old laptop is enough. The page needs no plugins and survives short disconnections (offline badge, keeps the last QR until it can refresh).

## Shared hosting
Works (no WebSockets, no long-running processes): point the domain to `backend/public`, create the database, run the migrations from SSH or a one-off route-less `php artisan` via the host panel. For phone notifications add the scheduler line above as a cron job in the panel.

## Mobile release
`flutter build appbundle --release --dart-define=API_BASE_URL=https://your-domain/api/v1` with your own keystore in `android/key.properties` (never committed). See `docs/PLAY_STORE.md`.

لم تُجرَّب هذه الخطوات على خادم حقيقي في بيئة البناء.
