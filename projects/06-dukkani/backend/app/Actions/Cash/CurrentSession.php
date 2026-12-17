<?php

namespace App\Actions\Cash;

use App\Models\CashSession;
use App\Models\User;
use Carbon\CarbonInterface;

class CurrentSession
{
    public function for(User $user): ?CashSession
    {
        return CashSession::query()->where('user_id', $user->id)->open()->latest('opened_at')->first();
    }

    /**
     * The drawer a sale/payment made at $at belongs to. An offline receipt synced later must land in the
     * session that was open when the cash was taken — not in whatever session happens to be open at sync
     * time (that would inflate the new session's expected cash and show a false shortage at closing).
     * When no session of this user covers $at (sold between sessions, or a slightly skewed device clock),
     * the currently open session is used.
     */
    public function at(User $user, CarbonInterface $at): ?CashSession
    {
        return CashSession::query()->where('user_id', $user->id)
            ->where('opened_at', '<=', $at)
            ->where(fn ($q) => $q->whereNull('closed_at')->orWhere('closed_at', '>', $at))
            ->latest('opened_at')->first()
            ?? $this->for($user);
    }
}
