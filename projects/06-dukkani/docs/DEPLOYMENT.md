# Deployment

## VPS (Ubuntu + Nginx + PHP-FPM 8.3 + MySQL 8)
1. `git clone` → `cd backend && composer install --no-dev --optimize-autoloader`
2. `.env`: `APP_ENV=production`, `APP_DEBUG=false`, `APP_URL=https://your-domain`, MySQL credentials. Timezone stays `UTC` (reports use Asia/Gaza days).
3. `php artisan key:generate && php artisan migrate --force`
4. Roles + the shop and its owner: `php artisan db:seed --class=RolesSeeder`, then `php artisan tinker`:
   ```php
   $shop = App\Models\Shop::create(['name' => 'اسم الدكان', 'phone' => '059…']);
   $shop->setOwnerPin('a-new-pin');
   App\Models\User::create(['shop_id' => $shop->id, 'name' => '…', 'phone' => '059…', 'password' => '…'])->assignRole('owner');
   ```
   Do **not** run the demo seeders in production.
5. `php artisan filament:assets && php artisan storage:link && php artisan optimize`
6. Nginx root → `backend/public`; HTTPS with Let's Encrypt (certbot). The app must use `https://` in production.
7. No queue worker or scheduler is required (imports and exports run in the request).
8. Backups: nightly `mysqldump` (the credit book is the shop's most valuable data), keep 14 copies off-server.
9. Enter today's USD rate in «أسعار الصرف» each morning (the till uses the latest one).

## Shared hosting
Works: point the domain to `backend/public`, PHP 8.3 with `zip`, `gd`, `intl`, `mbstring`. mPDF needs a writable `storage/app/mpdf`.

## Mobile release
`flutter build appbundle --dart-define=API_BASE_URL=https://your-domain/api/v1` with your own keystore in `android/key.properties` (never committed). See `docs/PLAY_STORE.md`.

لم تُجرَّب هذه الخطوات على خادم حقيقي في بيئة البناء.
