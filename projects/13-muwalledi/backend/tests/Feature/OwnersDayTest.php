<?php

use App\Actions\Collection\CloseSession;
use App\Actions\Ledger\RecordAdjustment;
use App\Actions\Ledger\RecordPayment;
use App\Actions\Ledger\ReversePayment;
use App\Actions\Service\CompleteServiceOrder;
use App\Actions\Service\CreateServiceOrder;
use App\Enums\BillingType;
use App\Enums\PaymentMethod;
use App\Enums\PeriodStatus;
use App\Enums\ServiceOrderStatus;
use App\Enums\ServiceOrderType;
use App\Enums\SubscriberStatus;
use App\Exceptions\BusinessRuleException;
use App\Filament\Resources\Payments\Pages\ListPayments;
use App\Filament\Resources\Subscribers\Pages\ViewSubscriber;
use App\Filament\Widgets\ReconnectReady;
use App\Models\Bill;
use App\Models\Subscriber;
use Carbon\CarbonImmutable;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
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

it('bills a cut-off subscriber whose reading synced after its week was closed, once', function () {
    tariff(BillingType::Metered, 3000);
    $s = subscriber(line(collector()));
    $start = (int) $s->activeMeter->start_reading;
    [$w1, $w2, $w3, $w4] = [period(28), period(21), period(14), period(7)];
    reading($s, $start + 10, daysAgo(24));
    issue($w1);
    issue($w2);
    $w2->update(['status' => PeriodStatus::Closed]);
    $s->update(['status' => SubscriberStatus::Disconnected]);
    reading($s, $start + 25, daysAgo(17)); // week 2, arrives after the close and after the cut

    expect(issue($w3)['issued'])->toBe(1);
    $w3->update(['status' => PeriodStatus::Closed]);
    expect(issue($w4)['issued'])->toBe(0)
        ->and(Bill::query()->where('subscriber_id', $s->id)->orderBy('id')->pluck('consumption_kwh')->all())->toBe([10, 15]);
});

it('lists a subscriber who was cut off without a reading as missing, only for the week of the cut', function () {
    tariff(BillingType::Metered, 3000);
    $s = subscriber(line($collector = collector()));
    $order = app(CreateServiceOrder::class)->handle($s, ServiceOrderType::Disconnect, admin(), 'debt');
    app(CompleteServiceOrder::class)->handle($order, $collector, daysAgo(10));

    expect($s->fresh()->status)->toBe(SubscriberStatus::Disconnected)
        ->and(issue(period(14))['missing_readings'])->toBe([$s->account_no])
        ->and(issue(period(7))['missing_readings'])->toBe([]);
});

it('keeps the cash, the reading and the order of a collector whose phone clock runs ahead', function () {
    $collector = collector();
    $s = subscriber(line($collector));
    $order = app(CreateServiceOrder::class)->handle($s, ServiceOrderType::Disconnect, admin(), 'debt');
    Sanctum::actingAs($collector);
    $ahead = now()->addHours(26)->toIso8601String();

    $this->postJson('/api/v1/collector/readings/batch', ['items' => [['client_uuid' => (string) Str::uuid(), 'subscriber_id' => $s->id,
        'value' => $s->activeMeter->start_reading + 5, 'read_at' => $ahead, 'photo_taken' => true]]])->assertJsonPath('results.0.status', 'created');
    $this->postJson('/api/v1/collector/payments/batch', ['items' => [['client_uuid' => (string) Str::uuid(), 'subscriber_id' => $s->id,
        'amount_minor' => 1000, 'method' => 'cash', 'paid_at' => $ahead]]])->assertJsonPath('results.0.status', 'created');
    $this->postJson("/api/v1/collector/service-orders/{$order->id}/done", ['done_at' => $ahead])->assertOk();

    expect($s->readings()->first()->read_at->isFuture())->toBeFalse()
        ->and($s->payments()->first()->paid_at->isFuture())->toBeFalse()
        ->and($order->fresh()->done_at->isFuture())->toBeFalse();
});

it('asks the accountant to confirm a dashboard payment above the balance', function () {
    $s = subscriber(line(collector()));
    app(RecordAdjustment::class)->handle($s, 5000, 'opening', admin());
    $this->actingAs(accountant());
    $page = fn () => Livewire::test(ViewSubscriber::class, ['record' => $s->id]);

    $page()->callAction('payment', data: ['currency' => 'ILS', 'amount' => '5000', 'method' => 'cash'])->assertHasActionErrors(['confirm_extra']);
    expect($s->payments()->count())->toBe(0);
    // 20 USD × 3.65 = 73 ILS, also above the 50 he owes
    $page()->callAction('payment', data: ['currency' => 'USD', 'amount' => '20', 'rate' => '3.65', 'method' => 'cash'])->assertHasActionErrors(['confirm_extra']);
    // the tick belongs to the amount it was given for
    $page()->mountAction('payment')->fillForm(['amount' => '60'])->fillForm(['confirm_extra' => true])->fillForm(['amount' => '6000'])
        ->callMountedAction()->assertHasActionErrors(['confirm_extra']);
    expect($s->payments()->count())->toBe(0);

    $page()->callAction('payment', data: ['currency' => 'ILS', 'amount' => '50', 'method' => 'cash'])->assertHasNoActionErrors();
    $page()->mountAction('payment')->fillForm(['amount' => '60'])->fillForm(['confirm_extra' => true])->callMountedAction()->assertHasNoActionErrors();
    expect($s->fresh()->balance())->toBe(-6000);
});
