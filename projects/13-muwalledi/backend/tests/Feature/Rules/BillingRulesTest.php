<?php

use App\Actions\Ledger\RecordPayment;
use App\Actions\Meters\ReplaceMeter;
use App\Enums\BillingType;
use App\Enums\BillStatus;
use App\Enums\LedgerType;
use App\Enums\PaymentMethod;
use App\Enums\PeriodStatus;
use App\Enums\PeriodType;
use App\Enums\SubscriberCategory;
use App\Enums\SubscriberStatus;
use App\Exceptions\BusinessRuleException;
use App\Models\Bill;
use App\Models\Setting;

beforeEach(function () {
    $this->collector = collector();
    $this->line = line($this->collector);
    $this->period = period(7); // today-7 … today-1
});

it('issues a weekly period computing the three billing types with the tariff in force at the period end', function () {
    tariff(BillingType::Metered, 2500, ['effective_from' => now()->subYear()->toDateString()]);
    // A newer tariff effective before the period end wins …
    tariff(BillingType::Metered, 2800, ['effective_from' => now()->subDays(3)->toDateString()]);
    // … but one starting after the period end does not.
    tariff(BillingType::Metered, 9900, ['effective_from' => now()->addDay()->toDateString()]);
    tariff(BillingType::Ampere, 1500);
    tariff(BillingType::Flat, 3000);

    $metered = subscriber($this->line);
    reading($metered, 1010, daysAgo(14)); // previous period
    reading($metered, 1050, daysAgo(4));  // 40 kWh in this period
    $ampere = subscriber($this->line, ['billing_type' => BillingType::Ampere, 'contracted_amperes' => 5]);
    $flat = subscriber($this->line, ['billing_type' => BillingType::Flat]);

    $report = issue($this->period);

    expect($report['issued'])->toBe(3)->and($report['missing_readings'])->toBe([]);
    $m = Bill::query()->where('subscriber_id', $metered->id)->first();
    expect($m->consumption_kwh)->toBe(40)->and($m->unit_price_minor)->toBe(2800)->and($m->amount_minor)->toBe(112_000)
        ->and($m->previous_reading)->toBe(1010)->and($m->current_reading)->toBe(1050);
    expect(Bill::query()->where('subscriber_id', $ampere->id)->value('amount_minor'))->toBe(7_500);
    expect(Bill::query()->where('subscriber_id', $flat->id)->value('amount_minor'))->toBe(3_000);
    expect($this->period->fresh()->status)->toBe(PeriodStatus::Issued)
        ->and($report['total_minor'])->toBe(112_000 + 7_500 + 3_000);
});

it('posts each bill to the ledger and carries the previous balance', function () {
    tariff(BillingType::Flat, 3000);
    $s = subscriber($this->line, ['billing_type' => BillingType::Flat]);
    issue(period(14));
    issue($this->period);
    $bill = Bill::query()->latest('id')->first();

    expect($bill->previous_balance_minor)->toBe(3000)->and($bill->total_minor)->toBe(6000)
        ->and($s->balance())->toBe(6000)
        ->and($s->ledgerEntries()->where('type', LedgerType::Bill->value)->count())->toBe(2);
});

it('reports metered subscribers without a reading and subscribers without a tariff', function () {
    tariff(BillingType::Metered, 2500);
    $noReading = subscriber($this->line);
    $noTariff = subscriber($this->line, ['category' => SubscriberCategory::Commercial, 'billing_type' => BillingType::Flat]);

    $report = issue($this->period);

    expect($report['issued'])->toBe(0)
        ->and($report['missing_readings'])->toBe([$noReading->account_no])
        ->and($report['missing_tariffs'])->toBe([$noTariff->account_no]);
});

it('can be re-run to bill late readings without double-billing', function () {
    tariff(BillingType::Metered, 2000);
    $a = subscriber($this->line);
    $b = subscriber($this->line);
    reading($a, 1010, daysAgo(3));
    issue($this->period);
    reading($b, 1020, daysAgo(2));

    $second = issue($this->period);

    expect($second['issued'])->toBe(1)->and(Bill::query()->count())->toBe(2);
});

it('skips non-active subscribers and refuses closed periods', function () {
    tariff(BillingType::Flat, 3000);
    subscriber($this->line, ['billing_type' => BillingType::Flat, 'status' => SubscriberStatus::Disconnected]);
    expect(issue($this->period)['issued'])->toBe(0);

    $this->period->update(['status' => PeriodStatus::Closed]);
    expect(fn () => issue($this->period))->toThrow(BusinessRuleException::class);
});

it('saves a kWh tariff above the official cap but warns on the bill and the report', function () {
    Setting::set('official_cap_per_kwh', 2900);
    $t = tariff(BillingType::Metered, 3100);
    expect($t->exceedsCap())->toBeTrue();

    $s = subscriber($this->line);
    reading($s, 1010, daysAgo(3));
    $report = issue($this->period);

    expect($report['above_cap'])->toBeTrue()->and($report['cap_minor'])->toBe(2900)
        ->and(Bill::query()->first()->above_cap)->toBeTrue();
});

it('uses the period type for ampere and flat tariffs', function () {
    tariff(BillingType::Ampere, 1500);
    tariff(BillingType::Ampere, 6000, ['period_type' => PeriodType::Monthly]);
    subscriber($this->line, ['billing_type' => BillingType::Ampere, 'contracted_amperes' => 2]);

    $monthly = period(30, 30, PeriodType::Monthly);
    issue($monthly);

    expect(Bill::query()->first()->amount_minor)->toBe(12_000);
});

it('sums consumption across a meter replacement within the period', function () {
    tariff(BillingType::Metered, 1000);
    $s = subscriber($this->line);
    reading($s, 1100, daysAgo(10));
    reading($s, 1130, daysAgo(5)); // +30 on the old meter
    app(ReplaceMeter::class)->handle($s->fresh(), admin(), 'NEW', 0); // no final reading passed
    reading($s, 20, daysAgo(2)); // +20 on the new meter

    issue($this->period);

    expect(Bill::query()->first()->consumption_kwh)->toBe(50);
});

it('lets only staff issue a period', function () {
    expect(fn () => issue($this->period, $this->collector))->toThrow(BusinessRuleException::class);
});

it('settles a new bill from existing credit', function () {
    tariff(BillingType::Flat, 3000);
    $s = subscriber($this->line, ['billing_type' => BillingType::Flat]);
    app(RecordPayment::class)->handle($s, 5000, PaymentMethod::Cash, accountant(), paidAt: daysAgo(10));

    issue($this->period);

    $bill = Bill::query()->first();
    expect($bill->status)->toBe(BillStatus::Paid)->and($bill->previous_balance_minor)->toBe(-5000)
        ->and($s->balance())->toBe(-2000);
});
