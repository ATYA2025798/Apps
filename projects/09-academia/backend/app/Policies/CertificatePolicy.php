<?php

namespace App\Policies;

use App\Models\Certificate;
use App\Models\User;

class CertificatePolicy
{
    use Concerns;

    public function viewAny(User $user): bool
    {
        return $this->office($user);
    }

    public function view(User $user, Certificate $model): bool
    {
        return $this->office($user) || ($user->isStudent() && $model->enrollment?->student?->user_id === $user->id);
    }

    public function create(User $user): bool
    {
        return $this->office($user);
    }

    public function update(User $user, Certificate $model): bool
    {
        return false;
    }

    public function delete(User $user, Certificate $model): bool
    {
        return false;
    }

    public function revoke(User $user, Certificate $model): bool
    {
        return $this->admin($user) && ! $model->isRevoked();
    }
}
