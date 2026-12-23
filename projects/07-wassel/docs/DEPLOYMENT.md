# Deployment

## VPS (Ubuntu + Nginx + PHP-FPM 8.3 + MySQL 8)
1. `git clone` → `cd backend && composer install --no-dev --optimize-autoloader`
2. `.env`: `APP_ENV=production`, `APP_DEBUG=false`, `APP_URL=https://your-domain`, MySQL credentials. Keep `APP_TIMEZONE` UTC (business dates use Asia/Gaza).
3. `php artisan key:generate && php artisan migrate --force && php artisan db:seed --class=RolesSeeder`
4. First admin: `php artisan tinker` → `User::create([...])->assignRole('admin')`. **Do not run the demo seeder in production.**
5. `php artisan filament:assets && php artisan storage:link && php artisan optimize`
6. Nginx root → `backend/public`, HTTPS with Let's Encrypt. `client_max_body_size 8m;` (proof photos ≤ 6 MB).
7. **Scheduler:** `* * * * * cd /path/backend && php artisan schedule:run >> /dev/null 2>&1` (daily pruning of location points, and phone notifications).
   Notifications are queued (four tries) and the scheduler empties the queue every minute, so no separate worker is needed; for no delay run
   `php artisan queue:work` under Supervisor. Firebase setup: `docs/PUSH.ar.md`, check with `php artisan push:test {phone}`.
8. **Reverb** under Supervisor: `php artisan reverb:start --host=0.0.0.0 --port=8080`, proxied at `wss://your-domain/app`;
   `REVERB_CLIENT_HOST=your-domain`, `REVERB_CLIENT_PORT=443`, `REVERB_CLIENT_SCHEME=https`. If Reverb is down every page polls.
9. **Proof photos** are on the private `local` disk (`storage/app/private/proofs`) and served only to signed-in users allowed to see the order. Back them up with the database.
10. Backups: nightly `mysqldump` + `storage/app/private`, keep 14 copies off-server.
11. Map tiles come from `tile.openstreetmap.org` (usage policy: light use, attribution shown). For heavy use, switch the tile URL in
    `resources/views/filament/pages/live-map.blade.php` and `resources/views/public/track.blade.php` to a paid/self-hosted provider.

## Shared hosting
Dashboard + API work (domain → `backend/public`, cron for the scheduler). Reverb needs a long-running process: set `BROADCAST_CONNECTION=null`.

## Mobile release
`flutter build appbundle --release --dart-define=API_BASE_URL=https://your-domain/api/v1` with your own keystore in `android/key.properties`
(never committed). See `PLAY_STORE.md` (location + foreground service declarations).

لم تُجرَّب هذه الخطوات على خادم حقيقي في بيئة البناء.
