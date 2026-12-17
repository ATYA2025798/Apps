<?php

namespace App\Actions\Sponsorships;

use App\Enums\OrphanStatus;
use App\Enums\SponsorshipStatus;
use App\Exceptions\BusinessRuleException;
use App\Models\Sponsorship;
use Illuminate\Support\Facades\DB;

/**
 * Pause / resume / end a sponsorship.
 * Rules: an ended sponsorship cannot be reopened; when an orphan has no active sponsorship left
 * (and was "sponsored") it goes back to "waiting"; resuming makes it "sponsored" again.
 */
class ChangeSponsorshipStatus
{
    public function handle(Sponsorship $sponsorship, SponsorshipStatus $to): Sponsorship
    {
        if ($sponsorship->status === SponsorshipStatus::Ended) {
            throw new BusinessRuleException(__('kafala.errors.sponsorship_ended'), 'status');
        }

        return DB::transaction(function () use ($sponsorship, $to) {
            $sponsorship->status = $to;
            if ($to === SponsorshipStatus::Ended && $sponsorship->end_date === null) {
                $sponsorship->end_date = now()->toDateString();
            }
            $sponsorship->save();

            $orphan = $sponsorship->orphan()->lockForUpdate()->firstOrFail();
            $hasActive = $orphan->activeSponsorships()->exists();

            if ($hasActive && $orphan->status === OrphanStatus::Waiting) {
                $orphan->update(['status' => OrphanStatus::Sponsored]);
            } elseif (! $hasActive && $orphan->status === OrphanStatus::Sponsored) {
                $orphan->update(['status' => OrphanStatus::Waiting]);
            }

            return $sponsorship;
        });
    }
}
