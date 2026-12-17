<?php

use App\Actions\Ledger\AllocatePayments;
use App\Actions\Ledger\RecordAdjustment;
use App\Actions\Ledger\RecordPayment;
use App\Enums\BillingType;
use App\Enums\BillStatus;
use App\Enums\Currency;
use App\Enums\PaymentMethod;
use App\Exceptions\BusinessRuleException;
use App\Models\Bill;
use App\Models\LedgerEntry;
use App\Models\Payment;
use App\Models\Setting;

beforeEach(function () {
    $this->collector = collector();
    $this->sub = subscriber(line($this->collector), ['billing_type' => BillingType::Flat]);
    tariff(BillingType::Flat, 3000);
    issue(period(21));
    issue(period(14));
    issue(period(7));
    $this->bills = Bill::query()->orderBy('id')->get(); // 3 × 30 ₪, oldest first
});

function pay(int $amount, ...$args): Payment
{
    return app(RecordPayment::class)->handle(test()->sub, $amount, PaymentMethod::Cash, test()->collector, ...$args);
}

it('applies a payment to the oldest unpaid bill first', function () {
    pay(4500);

    $b = $this->bills->map->fresh();
    expect($b[0]->status)->toBe(BillStatus::Paid)->and($b[0]->paid_minor)->toBe(3000)
        ->and($b[1]->status)->toBe(BillStatus::Partial)->and($b[1]->paid_minor)->toBe(1500)
        ->and($b[2]->status)->toBe(BillStatus::Unpaid)
        ->and($this->sub->balance())->toBe(4500);
});

it('keeps an overpayment as credit (negative balance)', function () {
    pay(10000);

    expect($this->bills->every(fn ($b) => $b->fresh()->status === BillStatus::Paid))->toBeTrue()
        ->and($this->sub->balance())->toBe(-1000);
});

it('posts a negative ledger entry and a receipt number', function () {
    $p = pay(1000);

    expect($p->receipt_no)->toMatch('/^R\d{2}-\d{6}$/')
        ->and(LedgerEntry::query()->where('reference_type', $p->getMorphClass())->value('amount_minor'))->toBe(-1000)
        ->and($p->collector_id)->toBe($this->collector->id);
});

it('is idempotent by client_uuid', function () {
    $uuid = fake()->uuid();
    $a = pay(1000, clientUuid: $uuid);
    $b = pay(1000, clientUuid: $uuid);

    expect($a->id)->toBe($b->id)->and(Payment::query()->count())->toBe(1)->and($this->sub->balance())->toBe(8000);
});

it('gives the same allocation whatever the sync order (late offline payment)', function () {
    pay(2000, paidAt: daysAgo(1));
    pay(2000, paidAt: daysAgo(3)); // older payment synced later

    $b = $this->bills->map->fresh();
    expect($b[0]->paid_minor)->toBe(3000)->and($b[1]->paid_minor)->toBe(1000);
    app(AllocatePayments::class)->handle($this->sub);
    expect($b[0]->fresh()->paid_minor)->toBe(3000);
});

it('converts a payment received in the other currency at the stored rate', function () {
    Setting::set('usd_rate', '3.70');
    $p = pay(1000, receivedCurrency: Currency::USD); // 10 $

    expect($p->amount_minor)->toBe(3700)->and($p->currency)->toBe(Currency::ILS)
        ->and($p->received_amount_minor)->toBe(1000)->and($p->exchange_rate)->toBe('3.70');
});

it('refuses zero amounts and future dates; payments are immutable', function () {
    expect(fn () => pay(0))->toThrow(BusinessRuleException::class)
        ->and(fn () => pay(100, paidAt: now()->addDay()))->toThrow(BusinessRuleException::class);

    $p = pay(100);
    expect(fn () => $p->update(['amount_minor' => 1]))->toThrow(LogicException::class)
        ->and(fn () => $p->delete())->toThrow(LogicException::class);
});

it('lets only the admin record an adjustment, with a reason', function () {
    expect(fn () => app(RecordAdjustment::class)->handle($this->sub, -500, 'خصم', accountant()))->toThrow(BusinessRuleException::class)
        ->and(fn () => app(RecordAdjustment::class)->handle($this->sub, -500, ' ', admin()))->toThrow(BusinessRuleException::class);

    app(RecordAdjustment::class)->handle($this->sub, -500, 'خصم عطل يومين', admin());
    expect($this->sub->balance())->toBe(8500);
});
