<?php

use App\Actions\Collection\CloseSession;
use App\Actions\Ledger\RecordPayment;
use App\Actions\Ledger\ReversePayment;
use App\Actions\Service\CreateServiceOrder;
use App\Enums\BillingType;
use App\Enums\PaymentMethod;
use App\Enums\PeriodStatus;
use App\Enums\ServiceOrderStatus;
use App\Enums\ServiceOrderType;
use App\Enums\SubscriberStatus;
use App\Exceptions\BusinessRuleException;
use App\Filament\Resources\Payments\Pages\ListPayments;
use App\Filament\Widgets\ReconnectReady;
use App\Models\Bill;
use App\Models\Subscriber;
use Carbon\CarbonImmutable;
use Livewire\Livewire;

/** Situations met while living an owner's and a collector's day (2026-12-22). */
function cash(Subscriber $s, int $amount, ...$args)
{
    return app(RecordPayment::class)->handle($s, $amount, PaymentMethod::Cash, $s->line->collector, ...$args);
}

it('bills the power used before a mid-week cut, but not a subscriber who was already off', function () {
    tariff(BillingType::Metered, 3000);
    $line = line(collector());
    [$cut, $off] = [subscriber($line), subscriber($line)];
    $start = (int) $cut->activeMeter->start_reading;
    reading($cut, $start + 20, daysAgo(3));
    $cut->update(['status' => SubscriberStatus::Disconnected]);
    $off->update(['status' => SubscriberStatus::Disconnected]);

    $report = issue(period(7));

    expect($cut->fresh()->balance())->toBe(60000)->and($off->fresh()->balance())->toBe(0)
        ->and($report['issued'])->toBe(1)->and($report['missing_readings'])->toBe([]);
});

it('bills a reading that was synced after its week was closed with the next week, once', function () {
    tariff(BillingType::Metered, 3000);
    $s = subscriber(line(collector()));
    $start = (int) $s->activeMeter->start_reading;
    [$w1, $w2, $w3] = [period(21), period(14), period(7)];
    reading($s, $start + 10, daysAgo(17));
    issue($w1);
    issue($w2);
    $w2->update(['status' => PeriodStatus::Closed]);
    reading($s, $start + 25, daysAgo(10)); // week 2, arrives after the close
    reading($s, $start + 30, daysAgo(3));
    issue($w3);

    expect(Bill::query()->where('subscriber_id', $s->id)->orderBy('id')->pluck('consumption_kwh')->all())->toBe([10, 20]);
});

it('does not bill the reading twice while its own week can still be issued', function () {
    tariff(BillingType::Metered, 3000);
    $s = subscriber(line(collector()));
    $start = (int) $s->activeMeter->start_reading;
    [$w1, $w2, $w3] = [period(21), period(14), period(7)];
    reading($s, $start + 10, daysAgo(17));
    issue($w1);
    issue($w2); // still open for late readings
    reading($s, $start + 25, daysAgo(10));
    reading($s, $start + 30, daysAgo(3));
    issue($w3);
    issue($w2);

    expect((int) Bill::query()->where('subscriber_id', $s->id)->sum('consumption_kwh'))->toBe(30);
});

it('brings a late cash payment into the settled day and asks for the confirmation again', function () {
    $s = subscriber(line(collector()), ['billing_type' => BillingType::Flat]);
    $day = CarbonImmutable::now('Asia/Gaza')->subDay()->toDateString();
    cash($s, 5000, paidAt: gaza("$day 10:00"));
    $close = app(CloseSession::class);
    $session = $close->confirm($close->handle($s->line->collector, $day, 5000), accountant());

    app(RecordPayment::class)->handle($s, 900, PaymentMethod::Transfer, $s->line->collector, paidAt: gaza("$day 11:00"));
    expect($session->fresh()->confirmed_at)->not->toBeNull(); // not cash

    cash($s, 3000, paidAt: gaza("$day 12:00"));
    expect($session->fresh())->collected_cash_minor->toBe(8000)->difference_minor->toBe(-3000)->payments_count->toBe(2)->confirmed_at->toBeNull();
});

it('calls off the cut when he pays everything first, and only then', function () {
    tariff(BillingType::Flat, 3000);
    $s = subscriber(line(collector()), ['billing_type' => BillingType::Flat]);
    issue(period(7));
    $order = app(CreateServiceOrder::class)->handle($s, ServiceOrderType::Disconnect, admin());
    $this->travel(1)->minutes();

    cash($s, 1000);
    expect($order->fresh()->status)->toBe(ServiceOrderStatus::Pending);
    cash($s, 2000);
    expect($order->fresh()->status)->toBe(ServiceOrderStatus::Cancelled)->and($order->fresh()->notes)->not->toBeEmpty();

    // A cut ordered for another reason (he owed nothing) stays.
    $other = app(CreateServiceOrder::class)->handle($s, ServiceOrderType::Disconnect, admin(), 'مغادرة المنزل');
    cash($s, 500);
    expect($other->fresh()->status)->toBe(ServiceOrderStatus::Pending);
});

it('shows the owner who paid and is still cut off, until the reconnection is ordered', function () {
    tariff(BillingType::Flat, 3000);
    $s = subscriber(line(collector()), ['billing_type' => BillingType::Flat]);
    issue(period(7));
    $s->update(['status' => SubscriberStatus::Disconnected]);
    $this->actingAs(admin());
    expect(ReconnectReady::canView())->toBeFalse();

    cash($s, 3000);
    expect(ReconnectReady::canView())->toBeTrue();
    Livewire::test(ReconnectReady::class)->assertCanSeeTableRecords([$s])->callTableAction('approve', $s);
    expect($s->serviceOrders()->where('type', 'reconnect')->count())->toBe(1)->and(ReconnectReady::canView())->toBeFalse();
});

it('cancels a payment typed with two extra zeros: balance, bills and the settled day are right again', function () {
    tariff(BillingType::Flat, 3000);
    $s = subscriber(line(collector()), ['billing_type' => BillingType::Flat]);
    issue(period(7));
    $day = CarbonImmutable::now('Asia/Gaza')->subDay()->toDateString();
    $wrong = cash($s, 300000, paidAt: gaza("$day 10:00"));
    cash($s, 1000, paidAt: gaza("$day 11:00"));
    $close = app(CloseSession::class);
    $session = $close->confirm($close->handle($s->line->collector, $day, 1000), accountant());

    $this->actingAs(admin());
    Livewire::test(ListPayments::class)->callTableAction('reverse', $wrong, ['reason' => 'صفران زيادة'])->assertHasNoTableActionErrors();

    expect($s->fresh()->balance())->toBe(2000)
        ->and($s->bills()->first()->paid_minor)->toBe(1000)
        ->and($wrong->fresh()->allocations()->count())->toBe(0)
        ->and($session->fresh())->collected_cash_minor->toBe(1000)->difference_minor->toBe(0)->payments_count->toBe(1)->confirmed_at->toBeNull();
    expect(fn () => app(ReversePayment::class)->handle($wrong, 'again', admin()))->toThrow(BusinessRuleException::class);
    expect($s->fresh()->balance())->toBe(2000);
});

it('lets only the owner cancel a payment, and only with a reason', function () {
    $p = cash(subscriber(line(collector()), ['billing_type' => BillingType::Flat]), 5000);
    expect(fn () => app(ReversePayment::class)->handle($p, 'x', accountant()))->toThrow(BusinessRuleException::class)
        ->and(fn () => app(ReversePayment::class)->handle($p, '  ', admin()))->toThrow(BusinessRuleException::class)
        ->and($p->fresh()->reversed_at)->toBeNull();
    $this->actingAs(accountant());
    Livewire::test(ListPayments::class)->assertTableActionHidden('reverse', $p);
});

it("tells the collector's phone which of today's payments were cancelled", function () {
    $s = subscriber(line(collector()), ['billing_type' => BillingType::Flat]);
    $p = cash($s, 5000);
    cash($s, 700);
    app(ReversePayment::class)->handle($p, 'مبلغ خطأ', admin());
    $this->actingAs($s->line->collector, 'sanctum')->getJson('/api/v1/collector/session')->assertOk()
        ->assertJsonPath('data.collected_cash_minor', 700)->assertJsonPath('data.reversed_receipts', [$p->receipt_no]);
});
