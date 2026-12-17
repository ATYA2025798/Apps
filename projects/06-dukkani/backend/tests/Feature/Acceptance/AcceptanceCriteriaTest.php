<?php

/*
 * Spec 06 §8 acceptance criteria — one test (or more) per criterion, named after it.
 */

use App\Actions\Ledger\RecordAdjustment;
use App\Actions\Ledger\RecordPayment;
use App\Actions\Ledger\ReverseEntry;
use App\Filament\Pages\Reports;
use App\Models\Customer;
use App\Models\LedgerEntry;
use App\Models\Product;
use App\Models\Sale;
use App\Models\SaleItem;
use App\Models\StockMovement;
use Illuminate\Support\Str;

it('AC1: customer balance always equals the sum of ledger entries (randomised over the API)', function () {
    $s = store();
    $customers = Customer::factory()->count(4)->create(['shop_id' => $s['shop']->id, 'credit_limit_minor' => null]);
    mt_srand(7);
    $this->actingAs($s['cashier'], 'sanctum');
    for ($i = 0; $i < 80; $i++) {
        $c = $customers->random();
        match (mt_rand(1, 4)) {
            1, 2 => $this->postJson('/api/v1/sales/batch', ['sales' => [salePayload([[$s['milk'], mt_rand(1, 4)], [$s['rice'], mt_rand(1, 999) / 1000]],
                ['payment_method' => mt_rand(0, 1) ? 'debt' : 'mixed', 'paid_cash_minor' => 100, 'customer_id' => $c->id])]])->assertOk(),
            3 => $this->postJson("/api/v1/customers/{$c->id}/payments", ['amount_minor' => mt_rand(1, 2500), 'currency' => mt_rand(0, 3) ? 'ILS' : 'USD', 'exchange_rate' => '3.65'])->assertCreated(),
            4 => app(RecordAdjustment::class)->handle($c, $s['owner'], mt_rand(-900, 900) ?: 5, 'adj'),
        };
        if ($i % 10 === 9 && ($e = LedgerEntry::whereNull('reverses_id')->whereDoesntHave('reversal')->inRandomOrder()->first())) {
            app(ReverseEntry::class)->handle($e, $s['owner'], 'r');
        }
    }
    $api = collect($this->getJson('/api/v1/customers?per_page=200')->json('data'))->keyBy('id');
    foreach ($customers as $c) {
        $sum = (int) LedgerEntry::where('customer_id', $c->id)->sum('amount_minor');
        expect($c->balanceMinor())->toBe($sum)->and($api[$c->id]['balance_minor'])->toBe($sum);
    }
    // and debts in the ledger equal what the sales put on credit
    expect((int) LedgerEntry::where('type', 'debt')->whereNull('reverses_id')->sum('amount_minor'))->toBe((int) Sale::sum('debt_minor'));
});

it('AC2: 100 receipts sold offline then synced — twice — are stored once, no duplicates', function () {
    $s = store();
    $s['milk']->update(['stock_milli' => 500_000]);
    $sales = [];
    for ($i = 0; $i < 100; $i++) {
        $sales[] = salePayload([[$s['milk'], 1 + $i % 3]], [
            'created_offline' => true,
            'sold_at' => now()->subHours(5)->addMinutes($i)->toIso8601String(),
            'payment_method' => $i % 4 === 0 ? 'debt' : 'cash',
            'customer_id' => $i % 4 === 0 ? $s['customer']->id : null,
        ]);
    }
    $s['customer']->update(['credit_limit_minor' => null]);
    $this->actingAs($s['cashier'], 'sanctum');

    // first sync in two batches (the app sends at most 50 per request), the connection drops and the app re-sends everything
    $first = array_merge(
        $this->postJson('/api/v1/sales/batch', ['sales' => array_slice($sales, 0, 50)])->json('results'),
        $this->postJson('/api/v1/sales/batch', ['sales' => array_slice($sales, 50)])->json('results'),
    );
    $second = $this->postJson('/api/v1/sales/batch', ['sales' => array_reverse($sales)])->json('results');

    expect(collect($first)->pluck('status')->unique()->all())->toBe(['created'])
        ->and(collect($second)->pluck('status')->unique()->all())->toBe(['duplicate'])
        ->and(Sale::count())->toBe(100)
        ->and(Sale::distinct('client_uuid')->count('client_uuid'))->toBe(100)
        ->and(SaleItem::count())->toBe(100)
        ->and(StockMovement::where('reason', 'sale')->count())->toBe(100)
        ->and(LedgerEntry::where('type', 'debt')->count())->toBe(25)
        ->and($s['milk']->fresh()->stock_milli)->toBe(500_000 - (int) array_sum(array_map(fn ($i) => (1 + $i % 3) * 1000, range(0, 99))))
        ->and(Sale::where('created_offline', true)->count())->toBe(100);
});

it('AC3: the cashier cannot reach profit reports (policy + API + dashboard)', function () {
    $s = store();
    expect($s['cashier']->can('view-reports'))->toBeFalse()
        ->and($s['cashier']->can('viewCost', Product::class))->toBeFalse();
    $this->actingAs($s['cashier'], 'sanctum')->getJson('/api/v1/reports/daily')->assertForbidden();
    $this->actingAs($s['cashier'], 'sanctum')->getJson('/api/v1/sync/catalog')->assertJsonMissingPath('products.0.cost_minor');
    $this->actingAs($s['cashier'])->get(route('exports.report.pdf'))->assertForbidden();
    $this->actingAs($s['cashier']);
    expect(Reports::canAccess())->toBeFalse();
    $res = $this->get('/admin/reports');
    expect($res->status())->toBeIn([302, 403]); // panel refuses: 403, or a redirect to the login page
    if ($res->status() === 302) {
        expect($res->headers->get('Location'))->toContain('/admin/login');
    }
});

it('AC4: the public statement page shows only that customer\'s data, by token', function () {
    $s = store();
    $other = customer($s['shop'], ['name' => 'زبون آخر سري']);
    app(RecordAdjustment::class)->handle($s['customer'], $s['owner'], 2500, 'دفتر قديم');
    app(RecordAdjustment::class)->handle($other, $s['owner'], 7777, 'ملاحظة سرية');
    app(RecordPayment::class)->handle($s['customer'], $s['cashier'], ['amount_minor' => 1000, 'client_uuid' => (string) Str::uuid()]);

    $this->get('/s/'.$s['customer']->statement_token)->assertOk()
        ->assertSee('زبون تجريبي')->assertSee('15.00')
        ->assertDontSee('زبون آخر سري')->assertDontSee('77.77')->assertDontSee($other->statement_token);
    $this->get('/s/'.Str::random(40))->assertNotFound();
    $this->getJson('/api/v1/customers/'.$s['customer']->id.'/statement')->assertUnauthorized();
});
