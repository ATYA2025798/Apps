<?php

namespace App\Policies;

use App\Models\Payment;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;

class PaymentPolicy extends StaffPolicy
{
    public function view(User $user, Model $model): bool
    {
        /** @var Payment $model */
        return $user->isStaff() || ($user->isSponsor() && $user->sponsor?->id === $model->sponsorship->sponsor_id);
    }

    /** Payments are financial records: never edited after creation (delete + re-record by admin). */
    public function update(User $user, Model $model): bool
    {
        return false;
    }
}
