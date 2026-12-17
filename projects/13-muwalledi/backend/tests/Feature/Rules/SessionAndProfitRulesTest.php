<?php

use App\Actions\Collection\CloseSession;
use App\Actions\Ledger\RecordPayment;
use App\Enums\BillingType;
use App\Enums\ExpenseCategory;
use App\Enums\PaymentMethod;
use App\Enums\SourceType;
use App\Exceptions\BusinessRuleException;
use App\Models\Bill;
use App\Models\Expense;
use App\Models\FuelLog;
use App\Models\PowerSource;
use App\Queries\ProfitReport;
use Carbon\CarbonImmutable;

it('settles a collector day: cash payments of that Gaza day vs handed over, difference shown', function () {
    $c = collector();
    $s = subscriber(line($c), ['billing_type' => BillingType::Flat]);
    $other = collector();
    $s2 = subscriber(line($other), ['billing_type' => BillingType::Flat]);
    $pay = app(RecordPayment::class);
    $day = CarbonImmutable::now('Asia/Gaza')->subDays(2)->toDateString();
    $next = CarbonImmutable::now('Asia/Gaza')->subDay()->toDateString();

    $pay->handle($s, 5000, PaymentMethod::Cash, $c, paidAt: gaza("$day 00:30"));  // counts (Gaza day, UTC previous day)
    $pay->handle($s, 2500, PaymentMethod::Cash, $c, paidAt: gaza("$day 23:30"));
    $pay->handle($s, 9900, PaymentMethod::Transfer, $c, paidAt: gaza("$day 12:00")); // not cash
    $pay->handle($s2, 7000, PaymentMethod::Cash, $other, paidAt: gaza("$day 12:00")); // other collector
    $pay->handle($s, 1111, PaymentMethod::Cash, $c, paidAt: gaza("$next 00:05")); // next Gaza day

    $session = app(CloseSession::class)->handle($c, $day, 7000);

    expect($session->payments_count)->toBe(2)->and($session->collected_cash_minor)->toBe(7500)
        ->and($session->handed_over_minor)->toBe(7000)->and($session->difference_minor)->toBe(-500);
});

it('recomputes on re-close, locks after confirmation, and is idempotent by client_uuid', function () {
    $c = collector();
    $day = CarbonImmutable::now('Asia/Gaza')->toDateString();
    $uuid = fake()->uuid();
    $close = app(CloseSession::class);
    $first = $close->handle($c, $day, 100, $uuid);
    expect($close->handle($c, $day, 999, $uuid)->id)->toBe($first->id)->and($first->fresh()->handed_over_minor)->toBe(100);

    $second = $close->handle($c, $day, 0);
    expect($second->id)->toBe($first->id)->and($second->difference_minor)->toBe(0);

    $close->confirm($second, accountant());
    expect(fn () => $close->handle($c, $day, 50))->toThrow(BusinessRuleException::class)
        ->and(fn () => $close->handle($c, CarbonImmutable::now('Asia/Gaza')->addDay()->toDateString(), 0))->toThrow(BusinessRuleException::class)
        ->and(fn () => $close->handle(accountant(), $day, 0))->toThrow(BusinessRuleException::class);
});

it('computes cost per kWh and profit margin per source (fuel + expenses ÷ billed kWh)', function () {
    $diesel = PowerSource::factory()->create(['type' => SourceType::Diesel]);
    $solar = PowerSource::factory()->create(['type' => SourceType::Solar]);
    $d = subscriber(line(null, $diesel));
    $sol = subscriber(line(null, $solar));
    tariff(BillingType::Metered, 2500);
    reading($d, 1300, daysAgo(3));   // 300 kWh
    reading($sol, 1100, daysAgo(3)); // 100 kWh
    issue(period(7));

    $from = CarbonImmutable::now('Asia/Gaza')->subDays(7)->toDateString();
    $to = CarbonImmutable::now('Asia/Gaza')->subDay()->toDateString();
    FuelLog::query()->create(['power_source_id' => $diesel->id, 'liters' => 100, 'price_per_liter_minor' => 2000, 'logged_on' => $from]); // 2000 ₪
    Expense::query()->create(['power_source_id' => $diesel->id, 'category' => ExpenseCategory::Oil, 'amount_minor' => 40000, 'spent_on' => $from]); // 400 ₪
    Expense::query()->create(['power_source_id' => $solar->id, 'category' => ExpenseCategory::Maintenance, 'amount_minor' => 20000, 'spent_on' => $to]); // 200 ₪
    Expense::query()->create(['power_source_id' => null, 'category' => ExpenseCategory::Salary, 'amount_minor' => 80000, 'spent_on' => $to]); // 800 ₪ shared 3:1
    Expense::query()->create(['power_source_id' => null, 'category' => ExpenseCategory::Salary, 'amount_minor' => 99999, 'spent_on' => '2020-01-01']); // outside

    $r = app(ProfitReport::class)->run($from, $to);
    [$dr, $sr] = $r['rows'];

    // diesel: revenue 300 × 25 = 7500 ₪; cost 2000 + 400 + 600 = 3000 ₪ → 10 ₪/kWh; margin 4500 ₪
    expect($dr['revenue_minor'])->toBe(750_000)->and($dr['fuel_minor'])->toBe(200_000)
        ->and($dr['expenses_minor'])->toBe(100_000)->and($dr['cost_minor'])->toBe(300_000)
        ->and($dr['cost_per_kwh_minor'])->toBe(1_000)->and($dr['sale_per_kwh_minor'])->toBe(2_500)
        ->and($dr['margin_minor'])->toBe(450_000);
    // solar: revenue 2500 ₪; cost 200 + 200 = 400 ₪ → 4 ₪/kWh; margin 2100 ₪
    expect($sr['cost_minor'])->toBe(40_000)->and($sr['cost_per_kwh_minor'])->toBe(400)->and($sr['margin_minor'])->toBe(210_000);
    expect($r['totals']['cost_minor'])->toBe(340_000)->and($r['totals']['kwh_billed'])->toBe(400)
        ->and($r['totals']['cost_per_kwh_minor'])->toBe(850)->and($r['totals']['margin_minor'])->toBe(660_000)
        ->and($r['shared_expenses_minor'])->toBe(80_000);
    expect(app(ProfitReport::class)->consumptionByLine($from, $to))->toHaveCount(2);
});
