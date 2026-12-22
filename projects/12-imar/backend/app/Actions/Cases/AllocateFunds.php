<?php

namespace App\Actions\Cases;

use App\Enums\CaseStage;
use App\Exceptions\BusinessRuleException;
use App\Models\Allocation;
use App\Models\CaseFile;
use App\Models\Partner;
use App\Models\User;
use App\Support\Clock;
use App\Support\Money;
use Illuminate\Support\Facades\DB;

/**
 * Record money allocated by a partner to an approved case. Admins may allocate for any partner (and thereby
 * assign it); a partner user only for its own partner on cases assigned to it. The first allocation of an
 * "approved" case moves it to "funded" (spec §3: funded by admin or by the partner on allocation).
 */
final class AllocateFunds
{
    public function __construct(private AdvanceCase $advance) {}

    public function handle(CaseFile $case, Partner $partner, int $amount, User $user, ?string $date = null): Allocation
    {
        if ($amount <= 0) {
            throw new BusinessRuleException(__('imar.errors.amount_positive'), 'amount');
        }

        return DB::transaction(function () use ($case, $partner, $amount, $user, $date) {
            // Fresh and locked: two allocations at the same moment must both count.
            $case = CaseFile::query()->lockForUpdate()->findOrFail($case->id);
            if ($case->stage->position() < CaseStage::Approved->position() || $case->stage === CaseStage::Closed) {
                throw new BusinessRuleException(__('imar.errors.allocation_stage'), 'case_id');
            }
            $isAdmin = $user->isAdmin();
            $isOwnPartner = $user->isPartner() && $user->partner_id === $partner->id && $case->partner_id === $partner->id;
            if (! $isAdmin && ! $isOwnPartner) {
                throw new BusinessRuleException(__('imar.errors.forbidden'), 'partner_id');
            }
            if ($case->partner_id !== null && $case->partner_id !== $partner->id) {
                throw new BusinessRuleException(__('imar.errors.case_has_other_partner'), 'partner_id');
            }

            $allocation = Allocation::query()->create([
                'partner_id' => $partner->id, 'case_id' => $case->id, 'amount' => $amount, 'currency' => Money::currency(),
                'allocated_on' => $date ?? Clock::today(), 'created_by' => $user->id,
            ]);
            $case->update(['partner_id' => $partner->id, 'funded_amount' => $case->funded_amount + $amount]);
            if ($case->stage === CaseStage::Approved) {
                $this->advance->handle($case, CaseStage::Funded, $user, __('imar.events.allocated', ['amount' => Money::format($amount)]));
            }

            return $allocation;
        });
    }
}
