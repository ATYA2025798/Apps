<?php

use App\Enums\AnnouncementType;
use App\Filament\Widgets\PriceRuler;
use App\Models\Announcement;
use App\Models\PowerSource;
use App\Models\Schedule;
use App\Queries\NetworkStatus;

beforeEach(function () {
    $this->source = PowerSource::factory()->create();
    [$this->a, $this->b] = [line(source: $this->source), line(source: $this->source)];
    Schedule::query()->create(['power_source_id' => $this->source->id, 'days' => [0, 1, 2, 3, 4, 5, 6], 'starts_at' => '16:00', 'ends_at' => '02:00', 'is_active' => true]);
    $this->travelTo(gaza('2026-12-22 17:00'));
    $this->status = fn () => app(NetworkStatus::class)->sources()->firstWhere('id', $this->source->id);
    $this->outage = fn (string $from, ?string $to, array $lines = [], AnnouncementType $type = AnnouncementType::PlannedOutage) => Announcement::query()
        ->create(['title' => 'x', 'body' => 'x', 'type' => $type, 'starts_at' => gaza($from), 'ends_at' => $to ? gaza($to) : null])->lines()->sync($lines);
});

it('runs until the end of a window that crosses midnight', function () {
    expect(($this->status)())->on->toBeTrue()->outage->toBeNull()
        ->until->format('Y-m-d H:i')->toBe('2026-12-23 02:00');
});

it('is off during an announced outage and comes back when it ends', function () {
    ($this->outage)('2026-12-22 16:30', '2026-12-22 19:00');

    expect($s = ($this->status)())->on->toBeFalse()
        ->and($s['next']->format('H:i'))->toBe('19:00')
        ->and($s['outage']['until']->format('H:i'))->toBe('19:00')
        ->and(array_column($s['lines'], 'on'))->toBe([false, false]);
});

it('stops at the start of the next outage, not at the end of the schedule', function () {
    ($this->outage)('2026-12-22 18:00', '2026-12-22 19:00');

    expect(($this->status)()['until']->format('H:i'))->toBe('18:00');
});

it('cuts only the lines an outage names', function () {
    ($this->outage)('2026-12-22 16:30', null, [$this->a->id], AnnouncementType::Fault);

    $s = ($this->status)();
    expect($s['on'])->toBeTrue()->and($s['outage'])->toBe(['until' => null, 'lines' => 1])
        ->and(collect($s['lines'])->pluck('on', 'id')->all())->toBe([$this->a->id => false, $this->b->id => true]);
});

it('ignores plain notices', function () {
    ($this->outage)('2026-12-22 16:30', null, [], AnnouncementType::Info);

    expect(($this->status)()['on'])->toBeTrue();
});

it('keeps price labels apart on the ruler', function (float $sale, float $cap, float $cost) {
    $m = PriceRuler::marks($sale, $cap, $cost);

    expect(abs($m['cost'] - ($m['side'] === 'end' ? $m['cap'] : $m['sale'])))->toBeGreaterThanOrEqual(22.9);
})->with([[90, 92, 85], [80, 92, 80], [70, 60, 92], [85, 92, 40], [92, 60, 75]]);
