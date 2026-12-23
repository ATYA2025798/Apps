# Deployment (VPS or shared hosting)

لم يُنشر النظام على خادم حقيقي من بيئة البناء — هذه خطوات موصى بها.

1. **Server:** PHP 8.3 (+ pdo_mysql, mbstring, intl, gd, bcmath), MySQL 8, Nginx/Apache pointing to `backend/public`, HTTPS (Let's Encrypt). HTTPS is required in production (tokens, patient accounts, stock data).
2. **Code:** `composer install --no-dev --optimize-autoloader`, copy `.env.example` → `.env`, set `APP_ENV=production`, `APP_DEBUG=false`, `APP_URL=https://…`, DB credentials, then `php artisan key:generate`. Keep the app timezone UTC (`config/app.php`); the pharmacy calendar is `config/dawai.php → display_timezone` (Asia/Gaza).
3. **Database:** `php artisan migrate --force`, then roles, the catalog and the first admin:
   `php artisan db:seed --class=RolesSeeder --force`, import your medicines CSV from the dashboard (الكتالوج ← الأدوية ← استيراد CSV), and `php artisan tinker` → `User::create([...])->assignRole('admin')`. Do **not** run `DawaiDemoSeeder` in production.
4. **Assets & caches:** `php artisan filament:assets && php artisan storage:link && php artisan optimize`.
5. **Scheduler (required, also sends phone notifications):** cron `* * * * * cd /path/backend && php artisan schedule:run >> /dev/null 2>&1` — runs `dawai:expire-batches` at 00:15 Gaza. On shared hosting without a per-minute cron, call `php artisan dawai:expire-batches` once a day shortly after midnight Gaza time.
6. **Queue:** `QUEUE_CONNECTION=database`. Phone notifications are queued (four tries). The scheduler above empties the queue every minute, so no separate worker is needed; for no delay run `php artisan queue:work` under Supervisor. Without a per-minute cron or a worker set `QUEUE_CONNECTION=sync`. Firebase setup: `docs/PUSH.ar.md`, check with `php artisan push:test {phone}`.
7. **Backups:** daily `mysqldump` + `storage/app`; keep 14 days off-server.
8. **Updates:** `git pull && composer install --no-dev && php artisan migrate --force && php artisan optimize`.
9. **Settings:** dashboard → الإعدادات: network name, default search radius, invoice footer (admin); each owner fills the pharmacy profile in الإعدادات (name, phone, address, working hours, night shift) and chooses whether it appears in public search.
