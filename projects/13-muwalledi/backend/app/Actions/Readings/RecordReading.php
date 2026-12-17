<?php

namespace App\Actions\Readings;

use App\Enums\ReadingFlag;
use App\Enums\ReadingSource;
use App\Enums\SubscriberStatus;
use App\Exceptions\BusinessRuleException;
use App\Models\Meter;
use App\Models\MeterReading;
use App\Models\Setting;
use App\Models\Subscriber;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;

/**
 * Spec §3 «القراءة»:
 * - must be ≥ the previous value of the same meter; lower values are refused unless an admin marks a rollover
 *   (consumption = 10^digits − previous + current);
 * - consumption > factor × average of the last N deltas → anomaly_high; zero for an active subscriber → anomaly_zero.
 * Idempotent by client_uuid: a repeat returns the stored reading (wasRecentlyCreated = false).
 */
class RecordReading
{
    public function handle(
        Subscriber $subscriber,
        int $value,
        CarbonInterface $readAt,
        User $by,
        ReadingSource $source,
        ?string $clientUuid = null,
        ?float $lat = null,
        ?float $lng = null,
        bool $rollover = false,
        ?string $notes = null,
    ): MeterReading {
        if ($clientUuid && ($existing = MeterReading::query()->where('client_uuid', $clientUuid)->first())) {
            if ((int) $existing->subscriber_id !== (int) $subscriber->id) {
                throw new BusinessRuleException(__('muwalledi.errors.uuid_conflict'), 'client_uuid');
            }

            return $existing;
        }

        $meter = $subscriber->activeMeter;
        if (! $meter instanceof Meter) {
            throw new BusinessRuleException(__('muwalledi.errors.no_meter'), 'subscriber_id');
        }
        if ($value < 0) {
            throw new BusinessRuleException(__('muwalledi.errors.reading_negative'), 'value');
        }
        if ($readAt->isAfter(now()->addMinutes(10))) {
            throw new BusinessRuleException(__('muwalledi.errors.reading_future'), 'read_at');
        }

        return DB::transaction(function () use ($subscriber, $meter, $value, $readAt, $by, $source, $clientUuid, $lat, $lng, $rollover, $notes) {
            $previous = $this->previousValue($meter, $readAt);
            $flag = ReadingFlag::None;

            if ($value < $previous) {
                if (! ($rollover && $by->isAdmin())) {
                    throw new BusinessRuleException(__('muwalledi.errors.reading_lower', ['previous' => $previous]), 'value');
                }
                $consumption = (10 ** $meter->digits) - $previous + $value;
                $flag = ReadingFlag::Rollover;
            } else {
                $consumption = $value - $previous;
                $flag = $this->anomalyFlag($subscriber, $meter, $consumption, $readAt);
            }

            return MeterReading::query()->create([
                'meter_id' => $meter->id,
                'subscriber_id' => $subscriber->id,
                'value' => $value,
                'consumption' => $consumption,
                'read_at' => $readAt,
                'collector_id' => $by->isCollector() ? $by->id : null,
                'lat' => $lat,
                'lng' => $lng,
                'flag' => $flag,
                'source' => $source,
                'client_uuid' => $clientUuid,
                'notes' => $notes,
            ]);
        });
    }

    /** Value of the last reading on this meter at or before $at, else the meter's start reading. */
    public function previousValue(Meter $meter, CarbonInterface $at): int
    {
        $last = MeterReading::query()->where('meter_id', $meter->id)->where('read_at', '<=', $at)
            ->orderByDesc('read_at')->orderByDesc('id')->value('value');

        return $last === null ? (int) $meter->start_reading : (int) $last;
    }

    public function anomalyFlag(Subscriber $subscriber, Meter $meter, int $consumption, CarbonInterface $at): ReadingFlag
    {
        if ($consumption === 0) {
            return $subscriber->status === SubscriberStatus::Active ? ReadingFlag::AnomalyZero : ReadingFlag::None;
        }

        $window = max(1, Setting::int('anomaly_window'));
        $deltas = MeterReading::query()
            ->where('subscriber_id', $subscriber->id)
            ->where('read_at', '<=', $at)
            ->whereNotNull('consumption')
            ->where('flag', '!=', ReadingFlag::Rollover->value)
            ->orderByDesc('read_at')->orderByDesc('id')
            ->limit($window)
            ->pluck('consumption');

        if ($deltas->isEmpty()) {
            return ReadingFlag::None;
        }
        $average = $deltas->sum() / $deltas->count();

        return $average > 0 && $consumption > Setting::int('anomaly_factor') * $average
            ? ReadingFlag::AnomalyHigh
            : ReadingFlag::None;
    }
}
