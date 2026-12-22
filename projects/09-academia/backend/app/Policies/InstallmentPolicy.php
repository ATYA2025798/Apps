<?php

namespace App\Policies;

use App\Models\Installment;
use App\Models\User;

class InstallmentPolicy
{
    use Concerns;

    public function viewAny(User $user): bool
    {
        return $this->office($user);
    }

    public function view(User $user, Installment $model): bool
    {
        return $this->office($user) || ($user->isStudent() && $model->enrollment?->student?->user_id === $user->id);
    }

    public function create(User $user): bool
    {
        return false;
    }

    public function update(User $user, Installment $model): bool
    {
        return $this->office($user);
    }

    public function delete(User $user, Installment $model): bool
    {
        return $this->admin($user) && ! $model->isPaid();
    }

    public function pay(User $user, Installment $model): bool
    {
        return $this->office($user) && ! $model->isPaid();
    }

    public function void(User $user, Installment $model): bool
    {
        return $this->admin($user) && $model->isPaid();
    }
}
