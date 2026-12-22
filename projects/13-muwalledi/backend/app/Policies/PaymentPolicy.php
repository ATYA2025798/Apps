<?php

namespace App\Policies;

use App\Models\User;
use App\Policies\Concerns\StaffPolicy;
use Illuminate\Database\Eloquent\Model;

/** Payments are append-only: admin and accountant record them; nobody edits or deletes (a wrong one is cancelled by the owner: ReversePayment). */
class PaymentPolicy extends StaffPolicy
{
    protected function writers(): array
    {
        return ['admin', 'accountant'];
    }

    public function update(User $user, Model $model): bool
    {
        return false;
    }

    public function delete(User $user, Model $model): bool
    {
        return false;
    }

    public function deleteAny(User $user): bool
    {
        return false;
    }
}
