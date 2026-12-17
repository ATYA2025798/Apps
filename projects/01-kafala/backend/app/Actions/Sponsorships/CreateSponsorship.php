<?php

namespace App\Actions\Sponsorships;

use App\Enums\OrphanStatus;
use App\Enums\SponsorshipStatus;
use App\Exceptions\BusinessRuleException;
use App\Models\Orphan;
use App\Models\Sponsorship;
use Illuminate\Support\Facades\DB;

/**
 * Flow 2 (matching): a sponsor (or several, by percentage) sponsors an orphan.
 * Rules:
 *  - the orphan's documents must have been reviewed;
 *  - suspended / graduated orphans cannot be sponsored;
 *  - share_percent is 1..100 and active+paused shares of an orphan never exceed 100%;
 *  - the same sponsor cannot hold two open sponsorships for the same orphan;
 *  - the orphan becomes "sponsored".
 */
class CreateSponsorship
{
    /** @param array{orphan_id:int, sponsor_id:int, amount_minor:int, currency:string, frequency:string, start_date:string, end_date?:?string, share_percent?:int} $data */
    public function handle(array $data): Sponsorship
    {
        return DB::transaction(function () use ($data) {
            /** @var Orphan $orphan */
            $orphan = Orphan::query()->lockForUpdate()->findOrFail($data['orphan_id']);
            $share = (int) ($data['share_percent'] ?? 100);

            if ($orphan->documents_reviewed_at === null) {
                throw new BusinessRuleException(__('kafala.errors.documents_not_reviewed'), 'orphan_id');
            }
            if (in_array($orphan->status, [OrphanStatus::Suspended, OrphanStatus::Graduated], true)) {
                throw new BusinessRuleException(__('kafala.errors.orphan_not_sponsorable'), 'orphan_id');
            }
            if ($share < 1 || $share > 100) {
                throw new BusinessRuleException(__('kafala.errors.share_range'), 'share_percent');
            }
            if ($share > $orphan->availableSharePercent()) {
                throw new BusinessRuleException(__('kafala.errors.share_exceeds', ['available' => $orphan->availableSharePercent()]), 'share_percent');
            }
            if ($data['amount_minor'] <= 0) {
                throw new BusinessRuleException(__('kafala.errors.amount_positive'), 'amount_minor');
            }
            $duplicate = $orphan->sponsorships()
                ->where('sponsor_id', $data['sponsor_id'])
                ->whereIn('status', [SponsorshipStatus::Active->value, SponsorshipStatus::Paused->value])
                ->exists();
            if ($duplicate) {
                throw new BusinessRuleException(__('kafala.errors.duplicate_sponsorship'), 'sponsor_id');
            }

            $sponsorship = Sponsorship::create([
                'orphan_id' => $orphan->id,
                'sponsor_id' => $data['sponsor_id'],
                'amount_minor' => $data['amount_minor'],
                'currency' => $data['currency'],
                'frequency' => $data['frequency'],
                'start_date' => $data['start_date'],
                'end_date' => $data['end_date'] ?? null,
                'share_percent' => $share,
                'status' => SponsorshipStatus::Active,
            ]);

            $orphan->update(['status' => OrphanStatus::Sponsored]);

            return $sponsorship;
        });
    }
}
