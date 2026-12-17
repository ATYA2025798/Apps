<?php

namespace App\Actions\Claims;

use App\Actions\Batches\AdvanceBatch;
use App\Enums\BatchStatus;
use App\Enums\ConflictStatus;
use App\Exceptions\BusinessRuleException;
use App\Models\MealClaim;
use App\Models\User;

/** Reviewer decision on a conflicting claim: approve (keep counting it) or void (excluded from totals). Never deletes. */
class ResolveConflict
{
    public function __construct(private AdvanceBatch $advance) {}

    public function handle(User $reviewer, MealClaim $claim, ConflictStatus $decision, ?string $note = null): MealClaim
    {
        if (! $claim->conflict_flag) {
            throw new BusinessRuleException(__('takiya.errors.not_a_conflict'), 'claim');
        }
        if ($decision === ConflictStatus::Pending) {
            throw new BusinessRuleException(__('takiya.errors.invalid_decision'), 'decision');
        }

        $claim->update([
            'conflict_status' => $decision,
            'reviewed_by' => $reviewer->id,
            'reviewed_at' => now(),
            'review_note' => $note,
        ]);

        $batch = $claim->batch;
        if ($batch && $batch->status === BatchStatus::Closed) {
            $this->advance->snapshot($batch);
            $batch->save();
        }

        return $claim;
    }
}
