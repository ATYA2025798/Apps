<?php

namespace App\Actions\Claims;

use App\Actions\Batches\AdvanceBatch;
use App\Enums\BatchStatus;
use App\Enums\ConflictStatus;
use App\Exceptions\BusinessRuleException;
use App\Models\MealClaim;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Takes back a meal recorded for the wrong family (e.g. the wrong name in the manual search). The row stays with the
 * reason, but it no longer counts nor blocks: the family can receive her own meal.
 */
class VoidClaim
{
    public function __construct(private AdvanceBatch $advance) {}

    public function handle(User $reviewer, MealClaim $claim, string $note): MealClaim
    {
        if ($claim->conflict_status === ConflictStatus::Voided) {
            throw new BusinessRuleException(__('takiya.errors.already_voided'), 'claim');
        }

        return DB::transaction(function () use ($reviewer, $claim, $note) {
            $key = $claim->dedupe_key;
            $review = ['reviewed_by' => $reviewer->id, 'reviewed_at' => now()];
            $claim->update($review + ['conflict_status' => ConflictStatus::Voided, 'dedupe_key' => null, 'review_note' => $note]);

            // A second receipt of the same family is now her only one.
            $next = $key ? MealClaim::query()->counted()->where('conflict_of_id', $claim->id)->orderBy('claimed_at')->first() : null;
            $next?->update($review + ['conflict_status' => ConflictStatus::Approved, 'dedupe_key' => $key]);

            if ($claim->batch?->status === BatchStatus::Closed) {
                $this->advance->snapshot($claim->batch);
                $claim->batch->save();
            }

            return $claim;
        });
    }
}
