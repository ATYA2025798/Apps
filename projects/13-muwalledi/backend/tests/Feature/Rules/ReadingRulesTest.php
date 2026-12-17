<?php

use App\Actions\Meters\ReplaceMeter;
use App\Enums\ReadingFlag;
use App\Enums\SubscriberStatus;
use App\Exceptions\BusinessRuleException;
use App\Models\Setting;

beforeEach(function () {
    $this->collector = collector();
    $this->line = line($this->collector);
    $this->sub = subscriber($this->line); // meter starts at 1000
});

it('computes consumption from the previous reading (meter start for the first one)', function () {
    $r1 = reading($this->sub, 1030, daysAgo(14));
    $r2 = reading($this->sub, 1055, daysAgo(7));

    expect($r1->consumption)->toBe(30)->and($r2->consumption)->toBe(25)
        ->and($r1->flag)->toBe(ReadingFlag::None)->and($r1->collector_id)->toBe($this->collector->id);
});

it('rejects a reading lower than the previous one of the same meter', function () {
    reading($this->sub, 1200, daysAgo(7));

    expect(fn () => reading($this->sub, 1150))->toThrow(BusinessRuleException::class);
    expect($this->sub->readings()->count())->toBe(1);
});

it('does not let a collector record a rollover, but lets the admin', function () {
    reading($this->sub, 999_990, daysAgo(7));

    expect(fn () => reading($this->sub, 15, by: $this->collector, rollover: true))->toThrow(BusinessRuleException::class);

    $r = reading($this->sub, 15, by: admin(), rollover: true);
    // 6-digit meter: 1 000 000 − 999 990 + 15
    expect($r->flag)->toBe(ReadingFlag::Rollover)->and($r->consumption)->toBe(25);
});

it('flags consumption above 3× the average of the last 4 cycles as anomaly_high', function () {
    $v = 1000;
    foreach ([20, 22, 18, 20] as $i => $kwh) {
        $v += $kwh;
        reading($this->sub, $v, daysAgo(40 - $i * 7));
    }
    // average 20 → 61 is > 60
    $spike = reading($this->sub, $v + 61, daysAgo(5));
    expect($spike->flag)->toBe(ReadingFlag::AnomalyHigh);

    $normal = reading($this->sub, $v + 61 + 60, daysAgo(1));
    // window is now [61, 20, 18, 22] → avg 30.25 → 60 is fine
    expect($normal->flag)->toBe(ReadingFlag::None);
});

it('uses the configured factor and window', function () {
    Setting::set('anomaly_factor', 2);
    reading($this->sub, 1010, daysAgo(10));
    expect(reading($this->sub, 1031, daysAgo(3))->flag)->toBe(ReadingFlag::AnomalyHigh);
});

it('does not flag the first reading (no history)', function () {
    expect(reading($this->sub, 5000, daysAgo(2))->flag)->toBe(ReadingFlag::None);
});

it('flags zero consumption for an active subscriber, not for a suspended one', function () {
    reading($this->sub, 1100, daysAgo(10));
    expect(reading($this->sub, 1100, daysAgo(3))->flag)->toBe(ReadingFlag::AnomalyZero);

    $suspended = subscriber($this->line, ['status' => SubscriberStatus::Suspended]);
    reading($suspended, 1100, daysAgo(10));
    expect(reading($suspended, 1100, daysAgo(3))->flag)->toBe(ReadingFlag::None);
});

it('compares with the reading before read_at when an offline reading arrives late', function () {
    reading($this->sub, 1100, daysAgo(2));
    // An older reading synced late: compared with the meter start, not with the newer one.
    $late = reading($this->sub, 1050, daysAgo(9));
    expect($late->consumption)->toBe(50);
});

it('refuses readings in the future and subscribers without a meter', function () {
    expect(fn () => reading($this->sub, 1100, now()->addDay()))->toThrow(BusinessRuleException::class);

    $ampere = subscriber($this->line)->forceFill([])->fresh();
    $ampere->meters()->delete();
    expect(fn () => reading($ampere, 10))->toThrow(BusinessRuleException::class);
});

it('replaces a meter: final reading on the old one, new meter starts fresh (admin only)', function () {
    reading($this->sub, 1500, daysAgo(10));
    $admin = admin();

    expect(fn () => app(ReplaceMeter::class)->handle($this->sub, $this->collector, 'NEW-1', 0))->toThrow(BusinessRuleException::class);

    $meter = app(ReplaceMeter::class)->handle($this->sub->fresh(), $admin, 'NEW-1', 0, 1520);
    expect($this->sub->fresh()->activeMeter->id)->toBe($meter->id)
        ->and($this->sub->meters()->whereNotNull('removed_at')->count())->toBe(1);

    $r = reading($this->sub, 12, now()->addMinute());
    expect($r->consumption)->toBe(12)->and($r->meter_id)->toBe($meter->id);
});
