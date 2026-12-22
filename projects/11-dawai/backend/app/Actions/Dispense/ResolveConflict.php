<?php

namespace App\Actions\Dispense;

use App\Models\StockConflict;
use App\Models\User;

/** Owner marks a stock conflict as reviewed (after a recount/adjustment). Clears the dispense flag when none remain. */
class ResolveConflict
{
    public function handle(User $user, StockConflict $conflict, ?string $note = null): StockConflict
    {
        if ($conflict->resolved_at === null) {
            $conflict->update(['resolved_at' => now(), 'resolved_by' => $user->id, 'note' => trim(($conflict->note ?? '')."\n".($note ?? '')) ?: null]);
            if ($conflict->dispense && $conflict->dispense->conflicts()->open()->doesntExist()) {
                $conflict->dispense->update(['has_conflict' => false]);
            }
        }

        return $conflict->refresh();
    }
}
