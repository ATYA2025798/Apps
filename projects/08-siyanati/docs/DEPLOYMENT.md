# Deployment

## VPS (Ubuntu + Nginx + PHP-FPM 8.3 + MySQL 8)
1. `git clone` → `cd backend && composer install --no-dev --optimize-autoloader`
2. `.env`: `APP_ENV=production`, `APP_DEBUG=false`, `APP_URL=https://your-domain`, MySQL credentials, `SHOP_*` and `WARRANTY_*`. Timezone stays `UTC` (shop time is Asia/Gaza).
3. `php artisan key:generate && php artisan migrate --force` — **back up `APP_KEY`**: lock codes are encrypted with it. When rotating, put the old key in `APP_PREVIOUS_KEYS`.
4. Roles + owner: `php artisan db:seed --class=RolesSeeder`, then `php artisan tinker` → `User::create([...])->assignRole('owner')`. Do **not** run the demo seeder in production.
5. `php artisan filament:assets && php artisan storage:link && php artisan optimize`
6. Nginx root → `backend/public`; HTTPS with Let's Encrypt. `client_max_body_size 10M;` for photos.
7. Queue worker (Supervisor) `php artisan queue:work` — optional today (no queued jobs), ready for future notifications. No scheduler needed.
8. Backups: nightly `mysqldump` + `storage/app/private` (photos, signatures), keep 14 copies off-server.

## Shared hosting
Works (no long-running processes needed): point the domain to `backend/public`, run migrations once over SSH.

## Mobile release
`flutter build appbundle --dart-define=API_BASE_URL=https://your-domain/api/v1` with your own keystore in `android/key.properties` (never committed). See `docs/PLAY_STORE.md`.

لم تُجرَّب هذه الخطوات على خادم حقيقي في بيئة البناء.
