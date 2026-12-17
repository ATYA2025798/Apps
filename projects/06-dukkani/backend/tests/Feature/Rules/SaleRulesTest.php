<?php

use App\Actions\Cash\OpenCashSession;
use App\Actions\Ledger\RecordAdjustment;
use App\Actions\Sales\RecordSale;
use App\Enums\LedgerType;
use App\Enums\LimitOverride;
use App\Enums\PaymentMethod;
use App\Exceptions\BusinessRuleException;
use App\Models\Sale;
use App\Models\StockMovement;

beforeEach(fn () => $this->s = store());

function sell(array $s, array $items, array $over = [], string $who = 'cashier'): Sale
{
    return app(RecordSale::class)->handle($s[$who], salePayload($items, $over))['sale'];
}

it('recomputes totals, keeps the cost at sale time and computes profit', function () {
    $sale = sell($this->s, [[$this->s['milk'], 2], [$this->s['rice'], '1.25']], ['discount_minor' => 100]);

    // 2 × 6.50 + 1.25 × 8.00 = 23.00 − 1.00
    expect($sale->subtotal_minor)->toBe(2300)->and($sale->total_minor)->toBe(2200)
        ->and($sale->cost_minor)->toBe(2 * 500 + 813) // 1.25 × 6.50 = 8.125 → 8.13
        ->and($sale->profitMinor())->toBe(2200 - 1813)
        ->and($sale->number)->toBe('S'.str_pad((string) $sale->id, 6, '0', STR_PAD_LEFT))
        ->and($sale->items)->toHaveCount(2)
        ->and($sale->items->firstWhere('product_id', $this->s['milk']->id)->unit_cost_minor)->toBe(500);

    // a later cost change does not alter the recorded profit
    $this->s['milk']->update(['cost_minor' => 600]);
    expect($sale->fresh()->cost_minor)->toBe(1813);
});

it('decrements stock and logs a sale movement per line', function () {
    sell($this->s, [[$this->s['milk'], 3], [$this->s['rice'], '0.5']]);

    expect($this->s['milk']->fresh()->stock_milli)->toBe(17_000)
        ->and($this->s['rice']->fresh()->stock_milli)->toBe(49_500)
        ->and(StockMovement::where('reason', 'sale')->sum('qty_milli'))->toBe(-3500);
});

it('allows stock to go negative (offline reality) instead of losing the sale', function () {
    sell($this->s, [[$this->s['soap'], 5]]);
    expect($this->s['soap']->fresh()->stock_milli)->toBe(-2000);
});

it('rejects fractional quantities for products sold by the piece', function () {
    expect(fn () => sell($this->s, [[$this->s['milk'], '1.5']]))->toThrow(BusinessRuleException::class);
});

it('rejects a discount larger than the subtotal', function () {
    expect(fn () => sell($this->s, [[$this->s['milk'], 1]], ['discount_minor' => 700]))->toThrow(BusinessRuleException::class);
});

it('posts credit sales to the customer ledger linked to the sale', function () {
    $sale = sell($this->s, [[$this->s['milk'], 2]], ['payment_method' => 'debt', 'customer_id' => $this->s['customer']->id]);

    expect($sale->debt_minor)->toBe(1300)->and($sale->paid_cash_minor)->toBe(0)
        ->and($sale->debtEntry->type)->toBe(LedgerType::Debt)
        ->and($sale->debtEntry->amount_minor)->toBe(1300)
        ->and($this->s['customer']->balanceMinor())->toBe(1300);
});

it('splits mixed payments into cash, app and debt', function () {
    $sale = sell($this->s, [[$this->s['milk'], 4]], ['payment_method' => 'mixed', 'paid_cash_minor' => 1000, 'paid_app_minor' => 600, 'customer_id' => $this->s['customer']->id]);

    expect([$sale->paid_cash_minor, $sale->paid_app_minor, $sale->debt_minor])->toBe([1000, 600, 1000])
        ->and($this->s['customer']->balanceMinor())->toBe(1000);
    expect(fn () => sell($this->s, [[$this->s['milk'], 1]], ['payment_method' => 'mixed', 'paid_cash_minor' => 900]))->toThrow(BusinessRuleException::class);
});

it('needs a customer for any debt', function () {
    expect(fn () => sell($this->s, [[$this->s['milk'], 1]], ['payment_method' => 'debt']))->toThrow(BusinessRuleException::class)
        ->and(fn () => sell($this->s, [[$this->s['milk'], 2]], ['payment_method' => 'mixed', 'paid_cash_minor' => 500]))->toThrow(BusinessRuleException::class);
});

it('rejects an online cashier credit sale over the limit without the owner PIN', function () {
    app(RecordAdjustment::class)->handle($this->s['customer'], $this->s['owner'], 9500, 'دفتر');
    $payload = ['payment_method' => 'debt', 'customer_id' => $this->s['customer']->id];

    expect(fn () => sell($this->s, [[$this->s['milk'], 1]], $payload))->toThrow(BusinessRuleException::class)
        ->and(fn () => sell($this->s, [[$this->s['milk'], 1]], $payload + ['owner_pin' => '9999']))->toThrow(BusinessRuleException::class)
        ->and(Sale::count())->toBe(0);
});

it('accepts an over-limit credit sale with the right owner PIN', function () {
    app(RecordAdjustment::class)->handle($this->s['customer'], $this->s['owner'], 9500, 'دفتر');
    $sale = sell($this->s, [[$this->s['milk'], 1]], ['payment_method' => 'debt', 'customer_id' => $this->s['customer']->id, 'owner_pin' => '1234']);

    expect($sale->limit_override)->toBe(LimitOverride::Pin)->and($this->s['customer']->balanceMinor())->toBe(10_150);
});

it('lets the owner sell over the limit himself', function () {
    app(RecordAdjustment::class)->handle($this->s['customer'], $this->s['owner'], 9500, 'دفتر');
    $sale = sell($this->s, [[$this->s['milk'], 1]], ['payment_method' => 'debt', 'customer_id' => $this->s['customer']->id], 'owner');

    expect($sale->limit_override)->toBe(LimitOverride::Owner);
});

it('accepts an offline over-limit sale without a valid PIN but flags it for review', function () {
    app(RecordAdjustment::class)->handle($this->s['customer'], $this->s['owner'], 9500, 'دفتر');
    $sale = sell($this->s, [[$this->s['milk'], 1]], ['payment_method' => 'debt', 'customer_id' => $this->s['customer']->id, 'created_offline' => true]);

    expect($sale->limit_override)->toBe(LimitOverride::Unverified)
        ->and(Sale::needsReview()->count())->toBe(1)
        ->and($this->s['customer']->balanceMinor())->toBe(10_150);
});

it('does not check the limit for customers without one', function () {
    $c = customer($this->s['shop'], ['credit_limit_minor' => null]);
    $sale = sell($this->s, [[$this->s['milk'], 20]], ['payment_method' => 'debt', 'customer_id' => $c->id]);
    expect($sale->limit_override)->toBe(LimitOverride::None);
});

it('is idempotent on client_uuid', function () {
    $payload = salePayload([[$this->s['milk'], 1]]);
    $a = app(RecordSale::class)->handle($this->s['cashier'], $payload);
    $b = app(RecordSale::class)->handle($this->s['cashier'], $payload);

    expect($b['duplicate'])->toBeTrue()->and($b['sale']->id)->toBe($a['sale']->id)
        ->and(Sale::count())->toBe(1)->and($this->s['milk']->fresh()->stock_milli)->toBe(19_000);
});

it('refuses products and customers of another shop', function () {
    $other = store();
    expect(fn () => sell($this->s, [[$other['milk'], 1]]))->toThrow(BusinessRuleException::class)
        ->and(fn () => sell($this->s, [[$this->s['milk'], 1]], ['payment_method' => 'debt', 'customer_id' => $other['customer']->id]))->toThrow(BusinessRuleException::class);
});

it('stores USD cash with the rate snapshot but counts the sale in ILS', function () {
    $sale = sell($this->s, [[$this->s['milk'], 2]], ['currency' => 'USD', 'exchange_rate' => '3.6', 'cash_foreign_minor' => 500]);
    expect($sale->paid_cash_minor)->toBe(1300)->and($sale->cash_foreign_minor)->toBe(500)
        ->and((string) $sale->exchange_rate)->toStartWith('3.6');
    expect(fn () => sell($this->s, [[$this->s['milk'], 1]], ['currency' => 'USD']))->toThrow(BusinessRuleException::class);
});

it('never stores a sale in the future when the device clock is ahead', function () {
    $sale = sell($this->s, [[$this->s['milk'], 1]], ['sold_at' => now()->addDays(2)->toIso8601String()]);
    expect($sale->sold_at->isAfter(now()->addMinute()))->toBeFalse();
});

it('attaches the sale to the cashier\'s open cash session', function () {
    $session = app(OpenCashSession::class)->handle($this->s['cashier'], 10_000);
    $sale = sell($this->s, [[$this->s['milk'], 1]]);
    expect($sale->cash_session_id)->toBe($session->id)->and($sale->payment_method)->toBe(PaymentMethod::Cash);
});
