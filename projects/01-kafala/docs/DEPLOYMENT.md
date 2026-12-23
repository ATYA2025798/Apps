# Deployment — كفالة

Target: a small VPS (2 vCPU / 2–4 GB RAM) with Ubuntu, Nginx, PHP 8.3-FPM, MySQL 8, ffmpeg. Shared hosting works for the dashboard/API but needs cron + a long-running queue alternative (see below).

## Steps
1. `git clone` the project, `cd backend`, `composer install --no-dev --optimize-autoloader`.
2. `.env`: `APP_ENV=production`, `APP_DEBUG=false`, `APP_URL=https://kafala.example.org`, MySQL credentials, `QUEUE_CONNECTION=database`.
3. `php artisan key:generate && php artisan migrate --force && php artisan db:seed --class=RolesSeeder --force`.
4. Create the first admin: `php artisan tinker` → `App\Models\User::create([...])->assignRole('admin')` (do **not** run the demo seeders in production).
5. `php artisan filament:assets && php artisan optimize`.
6. Nginx: root `backend/public`, `client_max_body_size 8M` (tus chunks are 2MB), `fastcgi_read_timeout 300`. PHP: `post_max_size=8M`, `upload_max_filesize=8M`.
7. HTTPS with Let's Encrypt (`certbot --nginx`). The mobile release build only talks HTTPS.
8. Queue worker (systemd or Supervisor): `php artisan queue:work --tries=2 --timeout=300` (videos and reports).
9. Scheduler (cron): `* * * * * cd /var/www/kafala/backend && php artisan schedule:run >> /dev/null 2>&1` — generates quarterly reports on 1 Jan/Apr/Jul/Oct 06:00 Asia/Gaza. Manual: `php artisan kafala:quarterly-reports 2026-Q4`.
   It also sends the phone notifications every minute from their own `push` queue, which the worker of step 8 does not touch; for no delay run a second worker `php artisan queue:work --queue=push`. Firebase setup: `docs/PUSH.ar.md`, check with `php artisan push:test {phone}`.

## Storage & backups
- All media (videos, signatures, documents, receipts, reports) are on the **private** disk `storage/app/private` and served only through policy-checked routes or the token page. Never `storage:link` this disk.
- Budget: ~15–30 MB per 720p delivery video × deliveries per month. Back up `storage/app/private` (rsync/rclone to object storage) and the database (`mysqldump` nightly, keep 30 days).
- Shared hosting without a worker: set `QUEUE_CONNECTION=sync` (video processing then runs inside the final tus PATCH request).

## Security checklist
- `APP_DEBUG=false`; `/docs/api` (Scramble) is only visible in the local environment by default.
- Rotate demo passwords; disable accounts with "الحساب فعّال".
- Share links expire after the configured days (default 180); links of rejected deliveries stop working immediately.
