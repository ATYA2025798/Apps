# Setup (local development)

## With Docker (recommended)
```bash
cd backend
cp .env.example .env
docker compose up -d --build                 # app :8000 · reverb :8080 · mysql :3306 · mailpit :8025
docker compose exec app php artisan key:generate
docker compose exec app php artisan migrate --seed
```
Dashboard: http://localhost:8000/admin · API: http://localhost:8000/api/v1 · tracking page: open any order → "فتح صفحة التتبع".
> Docker was **not available in the build environment**; the compose file follows the one used by the other apps of this repo.

## Without Docker (what the build environment used)
```bash
cd backend
composer install
cp .env.example .env && php artisan key:generate
# SQLite: DB_CONNECTION=sqlite, DB_DATABASE=/absolute/path/wassel.sqlite (create the empty file first)
# No Reverb: BROADCAST_CONNECTION=log (pages poll)
php artisan migrate --seed
php artisan filament:assets
php artisan serve
```

## Environment variables (besides Laravel's)
| Variable | Default | Meaning |
|---|---|---|
| `WASSEL_RETURN_FEE_PERCENT` | 50 | return fee charged to the merchant, % of the delivery fee |
| `BROADCAST_CONNECTION` | reverb | `null`/`log` → no WebSocket, everything polls |
| `REVERB_*`, `REVERB_CLIENT_*` | see `.env.example` | server→Reverb and browser/phone→Reverb addresses |

Other settings in `config/wassel.php`: max attempts (2), location interval (30 s), freshness (10 min), retention (7 days), default commission (40 %).

## Demo data
`php artisan migrate:fresh --seed` — deterministic, fictional: 10 zones, 8 merchants (one with an agreed fee), 12 drivers (one inactive),
420 customers with saved addresses (≈40 % with a pin), 1500 orders over 30 days, closed driver settlements with a few shortages,
weekly merchant settlements (paid + pending), live state for today. Demo logins: see README (password `password`).

## Tests
```bash
cd backend && php artisan test && ./vendor/bin/pint --test
cd ../mobile && flutter pub get && flutter analyze && flutter test
```
Flutter app against the local API: `flutter run --dart-define=API_BASE_URL=http://10.0.2.2:8000/api/v1` (Android emulator).
