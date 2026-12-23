# كفالة — Backend (Laravel 13 + Filament 5)

Dashboard at `/admin`, REST API at `/api/v1`, public sponsor page at `/v/{token}`.
See [`../README.md`](../README.md), [`../docs/SETUP.md`](../docs/SETUP.md), [`../docs/API.md`](../docs/API.md) and [`../docs/ARCHITECTURE.md`](../docs/ARCHITECTURE.md).

```bash
composer install && cp .env.example .env && php artisan key:generate
php artisan migrate --seed && php artisan serve
./vendor/bin/pest     # 169 tests
```
