<?php

namespace App\Queries;

use App\Enums\AnnouncementType;
use App\Enums\SubscriberStatus;
use App\Models\Announcement;
use App\Models\Line;
use App\Models\PowerSource;
use App\Models\Schedule;
use App\Support\LocalTime;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

/**
 * Which sources should be running right now: the published schedules minus the announced outages and faults.
 * Not a sensor on the generator. The app applies the same rule in power_now.dart.
 */
class NetworkStatus
{
    /** @return Collection<int, array{id:int, name:string, type:string, capacity_kva:?int, on:bool, until:?CarbonImmutable, next:?CarbonImmutable, outage:?array{until:?CarbonImmutable, lines:int}, subscribers:int, connected:int, lines:list<array{id:int, name:string, on:bool, subscribers:int}>}> */
    public function sources(?CarbonImmutable $now = null): Collection
    {
        $now = ($now ?? CarbonImmutable::now())->setTimezone(LocalTime::tz());
        $outages = $this->outages($now);

        return PowerSource::query()->where('is_active', true)->orderBy('id')
            ->with([
                'schedules' => fn ($q) => $q->where('is_active', true),
                'lines' => fn ($q) => $q->orderBy('route_order')->orderBy('id')->withCount([
                    'subscribers',
                    'subscribers as connected_count' => fn ($s) => $s->where('status', SubscriberStatus::Active->value),
                ]),
            ])->get()
            ->map(function (PowerSource $source) use ($now, $outages) {
                $scheduled = $this->windows($source->schedules, $now);
                $running = $this->covering($scheduled, $now) !== null;
                $lineIds = $source->lines->modelKeys();

                // An outage stops the whole source only when it reaches every one of its lines.
                $full = $outages->filter(fn (array $o) => $o['lines'] === [] || ($lineIds !== [] && array_diff($lineIds, $o['lines']) === []));
                $windows = $this->without($scheduled, $full);
                $current = $this->covering($windows, $now);

                $active = $outages->filter(fn (array $o) => $o['from']->lte($now) && ($o['to'] === null || $o['to']->gt($now)));
                $cut = fn (int $id) => $active->contains(fn (array $o) => $o['lines'] === [] || in_array($id, $o['lines'], true));
                $cutLines = array_values(array_filter($lineIds, $cut));
                $here = $active->filter(fn (array $o) => $o['lines'] === [] || array_intersect($lineIds, $o['lines']) !== []);

                return [
                    'id' => $source->id,
                    'name' => $source->name,
                    'type' => $source->type->value,
                    'capacity_kva' => $source->capacity_kva,
                    'on' => $current !== null,
                    'until' => $current[1] ?? null,
                    'next' => $current ? null : collect($windows)->map(fn (array $w) => $w[0])->filter(fn (CarbonImmutable $s) => $s->gt($now))->min(),
                    'outage' => $running && $here->isNotEmpty()
                        ? ['until' => $here->contains(fn (array $o) => $o['to'] === null) ? null : $here->max('to'), 'lines' => count($cutLines)]
                        : null,
                    'subscribers' => (int) $source->lines->sum('subscribers_count'),
                    'connected' => (int) $source->lines->sum('connected_count'),
                    'lines' => $source->lines->map(fn (Line $l) => [
                        'id' => $l->id, 'name' => $l->name, 'on' => $current !== null && ! in_array($l->id, $cutLines, true), 'subscribers' => (int) $l->subscribers_count,
                    ])->values()->all(),
                ];
            })->values();
    }

    /** @return Collection<int, array{from:CarbonImmutable, to:?CarbonImmutable, lines:list<int>}> No lines = every line. */
    private function outages(CarbonImmutable $now): Collection
    {
        return Announcement::query()->active()->with('lines:id')
            ->whereIn('type', [AnnouncementType::PlannedOutage->value, AnnouncementType::Fault->value])->get()
            ->map(fn (Announcement $a) => [
                'from' => $a->starts_at->toImmutable()->setTimezone($now->tz),
                'to' => $a->ends_at?->toImmutable()->setTimezone($now->tz),
                'lines' => $a->lines->modelKeys(),
            ])->toBase();
    }

    /**
     * Running windows from yesterday to a week ahead, overlaps joined. A window may cross midnight (18:00 → 02:00).
     *
     * @return list<array{CarbonImmutable, CarbonImmutable}>
     */
    private function windows(Collection $schedules, CarbonImmutable $now): array
    {
        $all = $schedules->flatMap(fn (Schedule $s) => collect(range(-1, 7))
            ->map(fn (int $offset) => $now->startOfDay()->addDays($offset))
            ->filter(fn (CarbonImmutable $day) => in_array($day->dayOfWeek, array_map('intval', $s->days), true))
            ->map(function (CarbonImmutable $day) use ($s) {
                $start = $day->setTimeFromTimeString((string) $s->starts_at);
                $end = $day->setTimeFromTimeString((string) $s->ends_at);

                return [$start, $end->lte($start) ? $end->addDay() : $end];
            }))->sortBy(fn (array $w) => $w[0]->getTimestamp())->values();

        $joined = [];
        foreach ($all as [$start, $end]) {
            $last = array_key_last($joined);
            if ($last !== null && $start->lte($joined[$last][1])) {
                $joined[$last][1] = $joined[$last][1]->max($end);
            } else {
                $joined[] = [$start, $end];
            }
        }

        return $joined;
    }

    /** @return list<array{CarbonImmutable, CarbonImmutable}> */
    private function without(array $windows, Collection $outages): array
    {
        foreach ($outages as $o) {
            $left = [];
            foreach ($windows as [$start, $end]) {
                if ($o['from']->gte($end) || ($o['to'] !== null && $o['to']->lte($start))) {
                    $left[] = [$start, $end];

                    continue;
                }
                if ($o['from']->gt($start)) {
                    $left[] = [$start, $o['from']];
                }
                if ($o['to'] !== null && $o['to']->lt($end)) {
                    $left[] = [$o['to'], $end];
                }
            }
            $windows = $left;
        }

        return $windows;
    }

    /** @return array{CarbonImmutable, CarbonImmutable}|null */
    private function covering(array $windows, CarbonImmutable $now): ?array
    {
        foreach ($windows as $w) {
            if ($now->gte($w[0]) && $now->lt($w[1])) {
                return $w;
            }
        }

        return null;
    }
}
