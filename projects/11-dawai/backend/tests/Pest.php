<?php

use App\Enums\Role;
use App\Models\Customer;
use App\Models\Product;
use App\Models\Shop;
use App\Models\User;
use Database\Seeders\RolesSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

pest()->extend(TestCase::class)
    ->use(RefreshDatabase::class)
    ->beforeEach(function () {
        $this->seed(RolesSeeder::class);
        Storage::fake('public');
        Storage::fake('local');
    })
    ->in('Feature', 'Unit');

function shop(array $attrs = []): Shop
{
    $shop = Shop::factory()->create($attrs);
    $shop->setOwnerPin('1234');

    return $shop->refresh();
}

function owner(?Shop $shop = null, array $attrs = []): User
{
    return User::factory()->create(['shop_id' => ($shop ?? shop())->id] + $attrs)->assignRole(Role::Owner->value);
}

function cashier(?Shop $shop = null, array $attrs = []): User
{
    return User::factory()->create(['shop_id' => ($shop ?? shop())->id] + $attrs)->assignRole(Role::Cashier->value);
}

function product(Shop $shop, array $attrs = []): Product
{
    return Product::factory()->create(['shop_id' => $shop->id] + $attrs);
}

function customer(Shop $shop, array $attrs = []): Customer
{
    return Customer::factory()->create(['shop_id' => $shop->id] + $attrs);
}

/** A sale payload as the app sends it. Items: [[Product, qty, ?unitPriceMinor], ...] */
function salePayload(array $items, array $over = []): array
{
    return $over + [
        'client_uuid' => (string) Str::uuid(),
        'sold_at' => now()->subMinutes(2)->toIso8601String(),
        'created_offline' => false,
        'payment_method' => 'cash',
        'items' => array_map(fn ($i) => [
            'product_id' => $i[0]->id,
            'qty' => (string) $i[1],
            'unit_price_minor' => $i[2] ?? $i[0]->price_minor,
        ], $items),
    ];
}

/** Standard scenario: one shop, owner, cashier, 3 products (one by weight), one customer with a 100 ₪ limit. */
function store(): array
{
    $shop = shop();

    return [
        'shop' => $shop,
        'owner' => owner($shop),
        'cashier' => cashier($shop),
        'milk' => product($shop, ['name' => 'حليب', 'price_minor' => 650, 'cost_minor' => 500, 'stock_milli' => 20_000, 'low_stock_milli' => 5_000]),
        'rice' => product($shop, ['name' => 'أرز', 'price_minor' => 800, 'cost_minor' => 650, 'stock_milli' => 50_000, 'unit' => 'kg', 'sold_by_weight' => true]),
        'soap' => product($shop, ['name' => 'صابون', 'price_minor' => 400, 'cost_minor' => 300, 'stock_milli' => 3_000, 'low_stock_milli' => 5_000]),
        'customer' => customer($shop, ['name' => 'زبون تجريبي', 'credit_limit_minor' => 10_000]),
    ];
}
