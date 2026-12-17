<?php

namespace App\Actions\Requests;

use App\Domain\Matching\DonorMatcher;
use App\Models\BloodRequest;
use App\Models\RequestNotification;
use App\Notifications\NewBloodRequest;
use App\Support\Settings;
use Illuminate\Support\Facades\DB;

/**
 * Spec §3: notify in batches — the first N matches immediately, the next N after the interval while units are missing.
 * Returns the number of donors notified in this batch.
 */
class NotifyNextBatch
{
    public function __construct(private DonorMatcher $matcher) {}

    public function handle(BloodRequest $request): int
    {
        if (! $request->isOpen() || $request->unitsRemaining() === 0) {
            return 0;
        }

        $batch = $this->matcher->candidates($request, Settings::get('batch_size'));
        $batchNo = $request->last_batch_no + 1;
        $now = now();

        DB::transaction(function () use ($request, $batch, $batchNo, $now) {
            foreach ($batch as $m) {
                RequestNotification::query()->create([
                    'blood_request_id' => $request->id,
                    'donor_id' => $m['donor']->id,
                    'batch_no' => $batchNo,
                    'distance_km' => $m['distance_km'],
                    'notified_at' => $now,
                ]);
            }
            // the batch clock advances even when nobody matched, so the next attempt waits for the interval
            $request->forceFill(['last_batch_no' => $batch->isEmpty() ? $request->last_batch_no : $batchNo, 'last_batch_at' => $now])->save();
        });

        foreach ($batch as $m) {
            $m['donor']->user?->notify(new NewBloodRequest($request, $m['distance_km']));
        }

        return $batch->count();
    }

    /** Is the request due for its next batch? */
    public static function isDue(BloodRequest $request): bool
    {
        if (! $request->isOpen() || $request->unitsRemaining() === 0) {
            return false;
        }

        return $request->last_batch_at === null
            || $request->last_batch_at->lessThanOrEqualTo(now()->subMinutes(Settings::get('batch_interval_minutes')));
    }
}
