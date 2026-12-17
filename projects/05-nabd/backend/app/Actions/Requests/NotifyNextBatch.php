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

    /**
     * @param  bool  $onlyIfDue  the scheduler passes true: the due check is repeated under the row lock so a
     *                           concurrent run (creation, "notify now", another tick) cannot send the same batch twice.
     */
    public function handle(BloodRequest $request, bool $onlyIfDue = false): int
    {
        [$locked, $batch] = DB::transaction(function () use ($request, $onlyIfDue) {
            $locked = BloodRequest::query()->with('hospital')->lockForUpdate()->find($request->id);
            if (! $locked || ! $locked->isOpen() || $locked->unitsRemaining() === 0 || ! $locked->hospital?->isVerified()) {
                return [$locked, collect()];
            }
            if ($onlyIfDue && ! self::isDue($locked)) {
                return [$locked, collect()];
            }

            $batch = $this->matcher->candidates($locked, Settings::get('batch_size'));
            $batchNo = $locked->last_batch_no + 1;
            $now = now();
            RequestNotification::query()->insertOrIgnore($batch->map(fn (array $m) => [
                'blood_request_id' => $locked->id,
                'donor_id' => $m['donor']->id,
                'batch_no' => $batchNo,
                'distance_km' => $m['distance_km'],
                'notified_at' => $now,
            ])->all());
            // the batch clock advances even when nobody matched, so the next attempt waits for the interval
            $locked->forceFill(['last_batch_no' => $batch->isEmpty() ? $locked->last_batch_no : $batchNo, 'last_batch_at' => $now])->save();

            return [$locked, $batch];
        });

        $request->setRawAttributes($locked?->getAttributes() ?? $request->getAttributes(), true);
        foreach ($batch as $m) {
            $m['donor']->user?->notify(new NewBloodRequest($locked, $m['distance_km']));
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
