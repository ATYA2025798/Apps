# Deployment (VPS or shared hosting)

لم يُنشر النظام على خادم حقيقي من بيئة البناء — هذه خطوات موصى بها.

1. **Server:** PHP 8.3 (+ pdo_mysql, mbstring, intl, gd, bcmath), MySQL 8, Nginx/Apache pointing to `backend/public`, HTTPS (Let's Encrypt). The app is required to use HTTPS in production (tokens + member data).
2. **Code:** `composer install --no-dev --optimize-autoloader`, copy `.env.example` → `.env`, set `APP_ENV=production`, `APP_DEBUG=false`, `APP_URL=https://…`, DB credentials, then `php artisan key:generate`.
3. **Database:** `php artisan migrate --force`, then create roles and the first admin:
   `php artisan db:seed --class=RolesSeeder --force` and `php artisan tinker` → `User::create([...])->assignRole('admin')`. Do **not** run the demo seeder in production.
4. **Assets & caches:** `php artisan filament:assets && php artisan storage:link && php artisan optimize`.
5. **Scheduler (required):** cron `* * * * * cd /path/backend && php artisan schedule:run >> /dev/null 2>&1` — runs `liyaqa:daily` (00:05 Gaza), the no-show marker (every 15 min) and the phone reminders (every minute). On shared hosting without cron, call `php artisan liyaqa:daily` daily from the panel's cron UI.
6. **Queue:** phone notifications are queued (four tries) and the scheduler empties the queue every minute, so no separate worker is needed; for no delay run `php artisan queue:work` under Supervisor. Firebase setup: `docs/PUSH.ar.md`, check with `php artisan push:test {phone}`.
7. **Backups:** daily `mysqldump` + `storage/app/public` (member photos); keep 14 days off-server.
8. **Updates:** `git pull && composer install --no-dev && php artisan migrate --force && php artisan optimize`.
9. **Settings:** in the dashboard → الإدارة → إعدادات النادي: gym name/phone/address (receipts, cards, WhatsApp text), exchange rates, reminder days, refund window. Then الأقسام وأوقاتها and الباقات.
