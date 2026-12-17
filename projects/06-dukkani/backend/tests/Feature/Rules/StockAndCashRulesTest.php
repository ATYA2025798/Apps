<?php

use App\Actions\Cash\CloseCashSession;
use App\Actions\Cash\OpenCashSession;
use App\Actions\Ledger\RecordPayment;
use App\Actions\Products\ImportProductsCsv;
use App\Actions\Sales\RecordSale;
use App\Actions\Stock\AdjustStock;
use App\Actions\Stock\RecordPurchase;
use App\Enums\StockReason;
use App\Exceptions\BusinessRuleException;
use App\Models\Category;
use App\Models\Product;
use App\Models\StockMovement;

beforeEach(fn () => $this->s = store());

it('adds stock and updates the weighted average cost on purchase', function () {
    // milk: 20 in stock at 5.00; buy 20 at 6.00 → 5.50
    $p = app(RecordPurchase::class)->handle($this->s['owner'], ['items' => [
        ['product_id' => $this->s['milk']->id, 'qty' => '20', 'unit_cost_minor' => 600],
        ['product_id' => $this->s['rice']->id, 'qty' => '10.5', 'unit_cost_minor' => 700],
    ]]);

    expect($p->total_minor)->toBe(12_000 + 7350)
        ->and($this->s['milk']->fresh()->stock_milli)->toBe(40_000)
        ->and($this->s['milk']->fresh()->cost_minor)->toBe(550)
        ->and(StockMovement::where('purchase_id', $p->id)->count())->toBe(2);
    expect(fn () => $p->update(['purchased_on' => '2020-01-01']))->toThrow(LogicException::class);
});

it('refuses empty purchases and products of another shop', function () {
    $other = store();
    expect(fn () => app(RecordPurchase::class)->handle($this->s['owner'], ['items' => []]))->toThrow(BusinessRuleException::class)
        ->and(fn () => app(RecordPurchase::class)->handle($this->s['owner'], ['items' => [['product_id' => $other['milk']->id, 'qty' => 1, 'unit_cost_minor' => 1]]]))
        ->toThrow(BusinessRuleException::class);
});

it('records damage as a negative movement and count adjustments with their sign', function () {
    app(AdjustStock::class)->handle($this->s['milk'], $this->s['owner'], StockReason::Damage, '2');
    app(AdjustStock::class)->handle($this->s['milk'], $this->s['owner'], StockReason::Adjust, '-1');
    app(AdjustStock::class)->handle($this->s['milk'], $this->s['owner'], StockReason::Adjust, '4');

    expect($this->s['milk']->fresh()->stock_milli)->toBe(21_000)
        ->and(StockMovement::where('reason', 'damage')->value('qty_milli'))->toBe(-2000);
    expect(fn () => app(AdjustStock::class)->handle($this->s['milk'], $this->s['owner'], StockReason::Sale, '1'))->toThrow(BusinessRuleException::class);
});

it('imports products from CSV: creates, updates by barcode and reports bad rows', function () {
    $csv = tempnam(sys_get_temp_dir(), 'csv');
    file_put_contents($csv, "\xEF\xBB\xBFname,barcode,category,unit,price,cost,stock,low_stock,sold_by_weight\n"
        ."شاي أخضر,2000000000008,مشروبات,piece,12.5,9,30,5,0\n"
        ."بندورة,,خضار,kg,5,3.5,40,5,1\n"
        ."{$this->s['milk']->name} معدل,{$this->s['milk']->barcode},,piece,7,,,,\n"
        ."سيء,1234567890123,,piece,5,,,,\n"
        .",,,,,,,,\n"
        ."بلا سعر,,,,abc,,,,\n");
    $res = app(ImportProductsCsv::class)->handle($this->s['owner'], $csv);

    expect($res['created'])->toBe(2)->and($res['updated'])->toBe(1)->and($res['errors'])->toHaveCount(2);
    $tea = Product::where('barcode', '2000000000008')->first();
    expect($tea->price_minor)->toBe(1250)->and($tea->cost_minor)->toBe(900)->and($tea->stock_milli)->toBe(30_000)
        ->and(Product::where('name', 'بندورة')->first()->sold_by_weight)->toBeTrue()
        ->and($this->s['milk']->fresh()->price_minor)->toBe(700)
        ->and($this->s['milk']->fresh()->stock_milli)->toBe(20_000) // stock untouched on update
        ->and(Category::where('shop_id', $this->s['shop']->id)->pluck('name')->all())->toContain('مشروبات', 'خضار');
});

it('opens one session per user and closes it with expected vs counted cash', function () {
    $c = $this->s['cashier'];
    app(OpenCashSession::class)->handle($c, 20_000);
    expect(fn () => app(OpenCashSession::class)->handle($c, 0))->toThrow(BusinessRuleException::class);

    app(RecordSale::class)->handle($c, salePayload([[$this->s['milk'], 2]]));                                   // +13.00 cash
    app(RecordSale::class)->handle($c, salePayload([[$this->s['milk'], 1]], ['payment_method' => 'app']));      // not in the drawer
    app(RecordSale::class)->handle($c, salePayload([[$this->s['milk'], 2]], ['payment_method' => 'mixed', 'paid_cash_minor' => 500, 'customer_id' => $this->s['customer']->id])); // +5.00
    app(RecordPayment::class)->handle($this->s['customer'], $c, ['amount_minor' => 300]);                         // +3.00

    $s = app(CloseCashSession::class)->handle($c, 22_000);
    expect($s->expected_minor)->toBe(20_000 + 1300 + 500 + 300)
        ->and($s->difference_minor)->toBe(22_000 - 22_100)
        ->and($s->isOpen())->toBeFalse();
    expect(fn () => app(CloseCashSession::class)->handle($c, 1))->toThrow(BusinessRuleException::class);
});

it('puts an offline sale/payment synced later into the drawer session that was open when it happened (E2E)', function () {
    $c = $this->s['cashier'];
    // morning session, closed; the cashier sold offline during it but synced only in the evening
    $this->travelTo(now()->setTime(8, 0));
    app(OpenCashSession::class)->handle($c, 10_000);
    $this->travelTo(now()->setTime(14, 0));
    $morning = app(CloseCashSession::class)->handle($c, 10_000);
    $this->travelTo(now()->setTime(18, 0));
    $evening = app(OpenCashSession::class)->handle($c, 5_000);

    $late = app(RecordSale::class)->handle($c, salePayload([[$this->s['milk'], 2]], [
        'created_offline' => true, 'sold_at' => now()->setTime(12, 30)->toIso8601String(),
    ]))['sale'];
    $latePay = app(RecordPayment::class)->handle($this->s['customer'], $c, [
        'amount_minor' => 700, 'occurred_at' => now()->setTime(12, 40)->toIso8601String(),
    ])['entry'];
    $now = app(RecordSale::class)->handle($c, salePayload([[$this->s['milk'], 1]], ['sold_at' => now()->toIso8601String()]))['sale'];
    // sold between sessions (no drawer open then) → falls back to the open drawer
    $gap = app(RecordSale::class)->handle($c, salePayload([[$this->s['soap'], 1]], ['sold_at' => now()->setTime(16, 0)->toIso8601String()]))['sale'];

    expect($late->cash_session_id)->toBe($morning->id)
        ->and($latePay->cash_session_id)->toBe($morning->id)
        ->and($now->cash_session_id)->toBe($evening->id)
        ->and($gap->cash_session_id)->toBe($evening->id);

    $closed = app(CloseCashSession::class)->handle($c, 5_000 + 650 + 400);
    expect($closed->expected_minor)->toBe(5_000 + 650 + 400)->and($closed->difference_minor)->toBe(0);
});
