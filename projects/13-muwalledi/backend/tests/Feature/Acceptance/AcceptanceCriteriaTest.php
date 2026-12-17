<?php

/**
 * Spec §8 acceptance criteria — one test (or more) per line, named after it.
 */

use App\Actions\Service\CreateServiceOrder;
use App\Actions\Service\SuggestDisconnections;
use App\Enums\BillingType;
use App\Enums\BillStatus;
use App\Enums\ReadingFlag;
use App\Enums\ServiceOrderType;
use App\Enums\SubscriberCategory;
use App\Enums\SubscriberStatus;
use App\Exceptions\BusinessRuleException;
use App\Models\Bill;
use App\Models\Expense;
use App\Models\FuelLog;
use App\Models\MeterReading;
use App\Models\Payment;
use App\Models\Setting;
use App\Queries\ProfitReport;
use Carbon\CarbonImmutable;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;

beforeEach(function () {
    $this->withHeader('Accept-Language', 'ar');
    $this->collector = collector();
    $this->line = line($this->collector);
});

it('AC1: a reading lower than the previous is refused, abnormal consumption is flagged, and the app must send a meter photo', function () {
    $s = subscriber($this->line);
    foreach ([1020, 1040, 1060, 1080] as $i => $v) {
        reading($s, $v, daysAgo(30 - $i * 7));
    }
    Sanctum::actingAs($this->collector);
    $res = $this->postJson('/api/v1/collector/readings/batch', ['items' => [
        ['client_uuid' => (string) Str::uuid(), 'subscriber_id' => $s->id, 'value' => 1070, 'read_at' => now()->subHour()->toIso8601String(), 'photo_taken' => true],
        ['client_uuid' => (string) Str::uuid(), 'subscriber_id' => $s->id, 'value' => 1200, 'read_at' => now()->subHour()->toIso8601String()],
        ['client_uuid' => (string) Str::uuid(), 'subscriber_id' => $s->id, 'value' => 1200, 'read_at' => now()->subHour()->toIso8601String(), 'photo_taken' => true],
        ['client_uuid' => (string) Str::uuid(), 'subscriber_id' => $s->id, 'value' => 1200, 'read_at' => now()->subMinutes(30)->toIso8601String(), 'photo_taken' => true],
    ]])->json('results');

    expect($res[0]['status'])->toBe('error')                                   // lower → refused
        ->and($res[1]['error'])->toBe(__('muwalledi.errors.photo_required'))   // no photo → refused
        ->and($res[2]['flag'])->toBe(ReadingFlag::AnomalyHigh->value)         // 120 kWh > 3 × 20
        ->and($res[3]['flag'])->toBe(ReadingFlag::AnomalyZero->value);        // 0 kWh for an active subscriber
});

it('AC2: issuing a weekly period bills the three types correctly with the tariff in force and warns above the cap', function () {
    Setting::set('official_cap_per_kwh', 2900);
    tariff(BillingType::Metered, 2600, ['effective_from' => now()->subYear()->toDateString()]);
    tariff(BillingType::Metered, 3000, ['effective_from' => now()->subDays(4)->toDateString()]); // in force at period end, above cap
    tariff(BillingType::Ampere, 1200);
    tariff(BillingType::Flat, 2500, ['category' => SubscriberCategory::TentPoint]);
    $m = subscriber($this->line);
    reading($m, 1045, daysAgo(2));
    $a = subscriber($this->line, ['billing_type' => BillingType::Ampere, 'contracted_amperes' => 3]);
    $f = subscriber($this->line, ['billing_type' => BillingType::Flat, 'category' => SubscriberCategory::TentPoint]);

    $report = issue(period(7));

    expect(Bill::query()->where('subscriber_id', $m->id)->value('amount_minor'))->toBe(45 * 3000)
        ->and(Bill::query()->where('subscriber_id', $a->id)->value('amount_minor'))->toBe(3 * 1200)
        ->and(Bill::query()->where('subscriber_id', $f->id)->value('amount_minor'))->toBe(2500)
        ->and($report['above_cap'])->toBeTrue()
        ->and(Bill::query()->where('subscriber_id', $m->id)->value('above_cap'))->toBeTrue();
});

it('AC3: 200 offline readings and 200 offline payments sync idempotently and payments settle the oldest bill', function () {
    tariff(BillingType::Metered, 2000);
    $subs = collect(range(1, 100))->map(fn () => subscriber($this->line));
    issue(period(21)); // no readings yet → no metered bills; keep a ledger history via flat later
    $readings = [];
    foreach ($subs as $s) {
        foreach ([[1010, 12], [1025, 4]] as [$v, $daysAgo]) {
            $readings[] = ['client_uuid' => (string) Str::uuid(), 'subscriber_id' => $s->id, 'value' => $v,
                'read_at' => daysAgo($daysAgo)->toIso8601String(), 'photo_taken' => true];
        }
    }
    Sanctum::actingAs($this->collector);

    $r1 = $this->postJson('/api/v1/collector/readings/batch', ['items' => $readings])->assertOk()->json('results');
    $r2 = $this->postJson('/api/v1/collector/readings/batch', ['items' => $readings])->assertOk()->json('results');
    expect(collect($r1)->where('status', 'created'))->toHaveCount(200)
        ->and(collect($r2)->where('status', 'duplicate'))->toHaveCount(200)
        ->and(MeterReading::query()->count())->toBe(200);

    issue(period(14)); // 10 kWh × 20 ₪ = 200 ₪ each
    issue(period(7));  // 15 kWh × 20 ₪ = 300 ₪ each
    $payments = $subs->flatMap(fn ($s) => [
        ['client_uuid' => (string) Str::uuid(), 'subscriber_id' => $s->id, 'amount_minor' => 15000, 'method' => 'cash', 'paid_at' => now()->subHours(3)->toIso8601String()],
        ['client_uuid' => (string) Str::uuid(), 'subscriber_id' => $s->id, 'amount_minor' => 10000, 'method' => 'cash', 'paid_at' => now()->subHours(2)->toIso8601String()],
    ])->all();

    $p1 = $this->postJson('/api/v1/collector/payments/batch', ['items' => $payments])->assertOk()->json('results');
    $p2 = $this->postJson('/api/v1/collector/payments/batch', ['items' => $payments])->assertOk()->json('results');
    expect(collect($p1)->where('status', 'created'))->toHaveCount(200)
        ->and(collect($p2)->where('status', 'duplicate'))->toHaveCount(200)
        ->and(Payment::query()->count())->toBe(200);

    $s = $subs->first();
    $bills = Bill::query()->where('subscriber_id', $s->id)->orderBy('id')->get();
    // 250 ₪ paid: the older 200 ₪ bill is paid, the newer 300 ₪ bill gets 50 ₪
    expect($bills[0]->status)->toBe(BillStatus::Paid)->and($bills[1]->status)->toBe(BillStatus::Partial)
        ->and($bills[1]->paid_minor)->toBe(5000)->and($s->balance())->toBe(25000);
});

it('AC4: the disconnect suggestion follows the rule, and reconnection only comes after payment', function () {
    Setting::set('disconnect_balance_threshold', 50000);
    Setting::set('disconnect_overdue_days', 5);
    tariff(BillingType::Flat, 20000);
    $late = subscriber($this->line, ['billing_type' => BillingType::Flat]);
    issue(period(16)); // due 8 days ago → overdue > 5
    $fine = subscriber($this->line, ['billing_type' => BillingType::Flat]);
    issue(period(7));

    $suggest = app(SuggestDisconnections::class);
    expect($suggest->query()->pluck('subscribers.id')->all())->toBe([$late->id]);

    $admin = admin();
    $order = app(CreateServiceOrder::class)->handle($late, ServiceOrderType::Disconnect, $admin, $suggest->reason($late->fresh()));
    Sanctum::actingAs($this->collector);
    $this->postJson("/api/v1/collector/service-orders/{$order->id}/done")->assertOk();
    expect($late->fresh()->status)->toBe(SubscriberStatus::Disconnected);

    expect(fn () => app(CreateServiceOrder::class)->handle($late->fresh(), ServiceOrderType::Reconnect, $admin))
        ->toThrow(BusinessRuleException::class);
    $this->postJson('/api/v1/collector/payments/batch', ['items' => [['client_uuid' => (string) Str::uuid(), 'subscriber_id' => $late->id,
        'amount_minor' => 40000, 'method' => 'cash', 'paid_at' => now()->subMinute()->toIso8601String()]]]);
    $re = app(CreateServiceOrder::class)->handle($late->fresh(), ServiceOrderType::Reconnect, $admin);
    $this->postJson("/api/v1/collector/service-orders/{$re->id}/done")->assertOk();
    expect($late->fresh()->status)->toBe(SubscriberStatus::Active);
});

it('AC5: the collector daily settlement shows the right difference', function () {
    $s = subscriber($this->line, ['billing_type' => BillingType::Flat]);
    Sanctum::actingAs($this->collector);
    $items = collect([3000, 4500, 2500])->map(fn ($a) => ['client_uuid' => (string) Str::uuid(), 'subscriber_id' => $s->id,
        'amount_minor' => $a, 'method' => 'cash', 'paid_at' => now()->subMinutes(5)->toIso8601String()])->all();
    $items[] = ['client_uuid' => (string) Str::uuid(), 'subscriber_id' => $s->id, 'amount_minor' => 9999, 'method' => 'transfer', 'paid_at' => now()->subMinutes(5)->toIso8601String()];
    $this->postJson('/api/v1/collector/payments/batch', ['items' => $items]);

    $this->postJson('/api/v1/collector/sessions/close', ['day' => CarbonImmutable::now('Asia/Gaza')->toDateString(), 'handed_over_minor' => 9500])
        ->assertSuccessful()->assertJsonPath('data.collected_cash_minor', 10000)->assertJsonPath('data.difference_minor', -500);
});

it('AC6: cost per kWh and profit margin are correct in the report', function () {
    $s = subscriber($this->line);
    tariff(BillingType::Metered, 3000);
    reading($s, 1500, daysAgo(2)); // 500 kWh → 15 000 ₪
    issue(period(7));
    $from = CarbonImmutable::now('Asia/Gaza')->subDays(7)->toDateString();
    FuelLog::query()->create(['power_source_id' => $this->line->power_source_id, 'liters' => 200, 'price_per_liter_minor' => 2500, 'logged_on' => $from]); // 5000 ₪
    Expense::query()->create(['power_source_id' => null, 'category' => 'salary', 'amount_minor' => 100000, 'spent_on' => $from]); // 1000 ₪

    $t = app(ProfitReport::class)->run($from, CarbonImmutable::now('Asia/Gaza')->toDateString())['totals'];
    expect($t['cost_minor'])->toBe(600000)->and($t['kwh_billed'])->toBe(500)
        ->and($t['cost_per_kwh_minor'])->toBe(1200)        // 6000 ₪ / 500 kWh = 12 ₪
        ->and($t['sale_per_kwh_minor'])->toBe(3000)
        ->and($t['margin_minor'])->toBe(1500000 - 600000);  // 9000 ₪
});

it('AC7: a collector sees only his lines and a subscriber only his own account', function () {
    $mine = subscriber($this->line);
    $theirs = subscriber(line(collector()));
    Sanctum::actingAs($this->collector);
    expect(collect($this->getJson('/api/v1/collector/route')->json('data'))->pluck('id')->all())->toBe([$mine->id]);
    $this->postJson('/api/v1/collector/readings/batch', ['items' => [['client_uuid' => (string) Str::uuid(), 'subscriber_id' => $theirs->id,
        'value' => 2000, 'read_at' => now()->subMinute()->toIso8601String(), 'photo_taken' => true]]])->assertJsonPath('results.0.status', 'error');

    Sanctum::actingAs(subscriberUser($mine));
    $this->getJson('/api/v1/me/account')->assertJsonPath('data.id', $mine->id);
    $this->getJson("/api/v1/subscribers/{$theirs->id}/statement.pdf")->assertForbidden();
});
