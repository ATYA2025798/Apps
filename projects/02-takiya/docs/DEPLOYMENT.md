# Deployment — تكية

Target: a small VPS (1–2 vCPU / 2 GB RAM), Ubuntu, Nginx, PHP 8.3-FPM, MySQL 8. Shared hosting also works (no queue or scheduler is required by this app).

## Steps
1. `git clone`, `cd backend`, `composer install --no-dev --optimize-autoloader`.
2. `.env`: `APP_ENV=production`, `APP_DEBUG=false`, `APP_URL=https://takiya.example.org`, MySQL credentials.
3. `php artisan key:generate && php artisan migrate --force && php artisan db:seed --class=RolesSeeder --force`.
4. First admin: `php artisan tinker` → `App\Models\User::create(['name'=>'…','phone'=>'05…','password'=>'…'])->assignRole('admin')`. Do **not** run the demo seeders in production.
5. `php artisan storage:link && php artisan filament:assets && php artisan optimize`.
6. Nginx root `backend/public`, `client_max_body_size 10M` (batch photos ≤ 4 MB each).
7. HTTPS with Let's Encrypt (`certbot --nginx`).
8. Optional cron for Laravel housekeeping: `* * * * * cd /var/www/takiya/backend && php artisan schedule:run >> /dev/null 2>&1`.

## Data, storage and backups
- Database is the source of truth: households, claims (never deleted — conflicts are reviewed), stock ledger, donations. Back up with `mysqldump` nightly (keep 30 days).
- Batch photos are on the **public** disk (`storage/app/public/batches`) because they appear on donor reports; don't upload photos that show beneficiaries' faces without consent.
- QR cards carry only a random token (`TK-…`). A lost card is fixed with **إعادة إصدار الرمز** — the old card stops working.

## Security checklist
- `APP_DEBUG=false`; `/docs/api` (Scramble) is local-only by default.
- Public report pages are throttled (60/min/IP) and show aggregates only.
- Distributors only see households of their assigned points (API returns 404 for others); phones are not sent to the app.
