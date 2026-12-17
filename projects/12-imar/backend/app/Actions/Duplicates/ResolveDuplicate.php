<?php

namespace App\Actions\Duplicates;

use App\Enums\DuplicateStatus;
use App\Exceptions\BusinessRuleException;
use App\Models\DuplicateFlag;
use App\Models\HousingUnit;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * A reviewer (in the area) or an admin resolves a flag:
 *  • dismiss — not the same home; both units continue.
 *  • merge   — the same home; `keep` survives, the other unit is marked merged_into and archived (soft-deleted)
 *              with its case. Other open flags of the archived unit are closed as merged too.
 */
final class ResolveDuplicate
{
    public function dismiss(DuplicateFlag $flag, User $user, ?string $note = null): DuplicateFlag
    {
        $this->guard($flag, $user);
        $flag->update(['status' => DuplicateStatus::Dismissed, 'resolved_by' => $user->id, 'resolved_at' => now(), 'resolution_note' => $note]);

        return $flag;
    }

    public function merge(DuplicateFlag $flag, int $keepUnitId, User $user, ?string $note = null): DuplicateFlag
    {
        $this->guard($flag, $user);
        if (! in_array($keepUnitId, [$flag->unit_a_id, $flag->unit_b_id], true)) {
            throw new BusinessRuleException(__('imar.errors.merge_keep_invalid'), 'keep_unit_id');
        }

        return DB::transaction(function () use ($flag, $keepUnitId, $user, $note) {
            $dropId = $flag->otherUnitId($keepUnitId);
            $drop = HousingUnit::query()->with('case')->findOrFail($dropId);
            $drop->update(['merged_into_id' => $keepUnitId]);
            $drop->case?->delete();
            $drop->delete();

            $resolved = ['status' => DuplicateStatus::Merged, 'resolved_by' => $user->id, 'resolved_at' => now()];
            $flag->update($resolved + ['resolution_note' => $note]);
            DuplicateFlag::query()->open()->involving($dropId)->whereKeyNot($flag->id)
                ->update($resolved + ['resolution_note' => __('imar.flags.auto_closed_by_merge', ['id' => $flag->id])]);

            return $flag->refresh();
        });
    }

    private function guard(DuplicateFlag $flag, User $user): void
    {
        if ($flag->status !== DuplicateStatus::Open) {
            throw new BusinessRuleException(__('imar.errors.flag_not_open'), 'status');
        }
        if (! $user->can('resolve', $flag)) {
            throw new BusinessRuleException(__('imar.errors.forbidden'), 'user');
        }
    }
}
