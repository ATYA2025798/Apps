<?php

use App\Models\Customer;
use App\Models\LedgerEntry;
use App\Models\Product;
use App\Models\Sale;
use App\Models\StockMovement;
use App\Queries\SalesReport;
use App\Support\Ean13;
use Database\Seeders\DatabaseSeeder;

it('seeds the demo grocery per spec §7 with consistent ledgers and stock', function () {
    $this->seed(DatabaseSeeder::class);

    $products = Product::all();
    expect($products)->toHaveCount(250)
        ->and($products->filter(fn ($p) => Ean13::isValid($p->barcode))->count())->toBe(250)
        ->and(Customer::count())->toBe(60)
        ->and(Customer::query()->inDebt()->count())->toBe(35);

    $days = Sale::query()->get(['sold_at'])->map(fn ($s) => $s->sold_at->setTimezone('Asia/Gaza')->toDateString())->unique();
    expect($days->count())->toBeGreaterThanOrEqual(89)->toBeLessThanOrEqual(90);

    // evening peak: 17:00–22:00 busier than 07:00–12:00
    $h = app(SalesReport::class)->byHour(1, now()->subDays(90)->toDateString(), now()->toDateString());
    expect(array_sum(array_slice($h, 17, 5)))->toBeGreaterThan(array_sum(array_slice($h, 7, 5)));

    // invariants: stock = Σ movements, debts = Σ sale debts (+ opening balances)
    foreach (Product::inRandomOrder()->limit(25)->get() as $p) {
        expect($p->stock_milli)->toBe((int) StockMovement::where('product_id', $p->id)->sum('qty_milli'))->toBeGreaterThanOrEqual(0);
    }
    expect((int) LedgerEntry::where('type', 'debt')->sum('amount_minor'))->toBe((int) Sale::sum('debt_minor'));
});
