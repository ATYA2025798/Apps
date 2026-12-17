<?php

namespace App\Policies;

use App\Models\Enrollment;
use App\Models\User;

class EnrollmentPolicy
{
    use Concerns;

    public function viewAny(User $user): bool
    {
        return $this->office($user);
    }

    public function view(User $user, Enrollment $model): bool
    {
        return $this->office($user) || ($user->isStudent() && $model->student?->user_id === $user->id);
    }

    public function create(User $user): bool
    {
        return $this->office($user);
    }

    public function update(User $user, Enrollment $model): bool
    {
        return $this->office($user);
    }

    public function delete(User $user, Enrollment $model): bool
    {
        return $this->admin($user) && ! $model->installments()->whereNotNull('paid_at')->exists();
    }
}
