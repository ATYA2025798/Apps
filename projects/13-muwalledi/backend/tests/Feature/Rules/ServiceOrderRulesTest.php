<?php

use App\Actions\Ledger\RecordPayment;
use App\Actions\Service\CompleteServiceOrder;
use App\Actions\Service\CreateServiceOrder;
use App\Actions\Service\SuggestDisconnections;
use App\Enums\BillingType;
use App\Enums\LedgerType;
use App\Enums\PaymentMethod;
use App\Enums\ServiceOrderStatus;
use App\Enums\ServiceOrderType;
use App\Enums\SubscriberStatus;
use App\Exceptions\BusinessRuleException;
use App\Models\Bill;
use App\Models\Setting;

beforeEach(function () {
    Setting::set('disconnect_balance_threshold', 10000);
    Setting::set('disconnect_overdue_days', 7);
    Setting::set('due_days', 3);
    Setting::set('reconnect_fee', 1500);
    $this->collector = collector();
    $this->line = line($this->collector);
    $this->admin = admin();
    tariff(BillingType::Flat, 3000);
});

function suggested(): array
{
    return app(SuggestDisconnections::class)->query()->pluck('account_no')->all();
}

it('suggests disconnecting a subscriber whose debit balance exceeds the threshold', function () {
    $big = subscriber($this->line, ['billing_type' => BillingType::Flat]);
    $small = subscriber($this->line, ['billing_type' => BillingType::Flat]);
    foreach ([2, 1] as $i) {
        // two recent bills (not overdue yet) of 30 ₪ each
    }
    app(\App\Actions\Ledger\PostEntry::class)->handle($big, LedgerType::Adjustment, 12000, null, 'رصيد سابق');
    app(\App\Actions\Ledger\PostEntry::class)->handle($small, LedgerType::Adjustment, 5000, null, 'رصيد سابق');

    expect(suggested())->toBe([$big->account_no]);
});

it('suggests disconnecting a subscriber with a bill overdue more than N days', function () {
    $late = subscriber($this->line, ['billing_type' => BillingType::Flat]);
    issue(period(20)); // ends 14 days ago, due 11 days ago → overdue > 7
    $recent = subscriber($this->line, ['billing_type' => BillingType::Flat]);
    issue(period(7)); // both billed; due date 2 days ahead

    expect(suggested())->toBe([$late->account_no]);

    // paying the old bill clears the suggestion
    app(RecordPayment::class)->handle($late, 3000, PaymentMethod::Cash, $this->collector);
    expect(suggested())->toBe([]);
});

it('does not suggest twice once an order is pending, and the admin approves', function () {
    $s = subscriber($this->line, ['billing_type' => BillingType::Flat]);
    app(\App\Actions\Ledger\PostEntry::class)->handle($s, LedgerType::Adjustment, 20000, null, 'دين');
    $order = app(CreateServiceOrder::class)->handle($s, ServiceOrderType::Disconnect, $this->admin, 'دين');

    expect($order->assigned_to)->toBe($this->collector->id)->and(suggested())->toBe([])
        ->and(fn () => app(CreateServiceOrder::class)->handle($s, ServiceOrderType::Disconnect, accountant()))->toThrow(BusinessRuleException::class);
});

it('disconnects when done, reconnects only after payment and charges the reconnect fee', function () {
    $s = subscriber($this->line, ['billing_type' => BillingType::Flat]);
    app(\App\Actions\Ledger\PostEntry::class)->handle($s, LedgerType::Adjustment, 20000, null, 'دين');
    $order = app(CreateServiceOrder::class)->handle($s, ServiceOrderType::Disconnect, $this->admin);
    app(CompleteServiceOrder::class)->handle($order, $this->collector);
    expect($s->fresh()->status)->toBe(SubscriberStatus::Disconnected);

    expect(fn () => app(CreateServiceOrder::class)->handle($s->fresh(), ServiceOrderType::Reconnect, $this->admin))
        ->toThrow(BusinessRuleException::class);

    app(RecordPayment::class)->handle($s, 20000, PaymentMethod::Cash, $this->collector);
    $re = app(CreateServiceOrder::class)->handle($s->fresh(), ServiceOrderType::Reconnect, $this->admin);
    expect($re->fee_minor)->toBe(1500);

    $done = app(CompleteServiceOrder::class)->handle($re, $this->collector);
    expect($done->status)->toBe(ServiceOrderStatus::Done)
        ->and($s->fresh()->status)->toBe(SubscriberStatus::Active)
        ->and($s->balance())->toBe(1500)
        ->and($s->ledgerEntries()->where('type', LedgerType::ReconnectFee->value)->count())->toBe(1);

    // completing twice is a no-op
    app(CompleteServiceOrder::class)->handle($done, $this->collector);
    expect($s->balance())->toBe(1500);
});

it('cannot complete a cancelled order nor disconnect a non-active subscriber', function () {
    $s = subscriber($this->line, ['billing_type' => BillingType::Flat]);
    $order = app(CreateServiceOrder::class)->handle($s, ServiceOrderType::Disconnect, $this->admin);
    app(CompleteServiceOrder::class)->cancel($order, $this->admin);

    expect(fn () => app(CompleteServiceOrder::class)->handle($order->fresh(), $this->collector))->toThrow(BusinessRuleException::class);

    $s->update(['status' => SubscriberStatus::Suspended]);
    expect(fn () => app(CreateServiceOrder::class)->handle($s->fresh(), ServiceOrderType::Disconnect, $this->admin))->toThrow(BusinessRuleException::class);
});
