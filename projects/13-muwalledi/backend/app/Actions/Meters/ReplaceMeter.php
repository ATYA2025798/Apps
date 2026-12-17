<?php

namespace App\Actions\Meters;

use App\Actions\Readings\RecordReading;
use App\Enums\ReadingSource;
use App\Exceptions\BusinessRuleException;
use App\Models\Meter;
use App\Models\Subscriber;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Admin-only meter replacement: optionally records the old meter's final reading, closes it and installs a new one
 * with its start reading. Billing sums consumption across both meters for the period.
 */
class ReplaceMeter
{
    public function __construct(private RecordReading $readings) {}

    public function handle(Subscriber $subscriber, User $admin, string $newSerial, int $startReading, ?int $finalReading = null, int $digits = 6): Meter
    {
        if (! $admin->isAdmin()) {
            throw new BusinessRuleException(__('muwalledi.errors.admin_only'));
        }

        return DB::transaction(function () use ($subscriber, $admin, $newSerial, $startReading, $finalReading, $digits) {
            $old = $subscriber->activeMeter;
            if ($old && $finalReading !== null) {
                $this->readings->handle($subscriber, $finalReading, now(), $admin, ReadingSource::Dashboard, notes: __('muwalledi.meter_final_reading'));
            }
            $old?->update(['removed_at' => now()->toDateString()]);

            $meter = Meter::query()->create([
                'subscriber_id' => $subscriber->id,
                'serial' => $newSerial,
                'start_reading' => $startReading,
                'digits' => $digits,
                'installed_at' => now()->toDateString(),
            ]);
            $subscriber->unsetRelation('activeMeter');

            return $meter;
        });
    }
}
