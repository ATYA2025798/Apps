<?php

namespace App\Actions\Cash;

use App\Models\CashSession;
use App\Models\User;

class CurrentSession
{
    public function for(User $user): ?CashSession
    {
        return CashSession::query()->where('user_id', $user->id)->open()->latest('opened_at')->first();
    }
}
