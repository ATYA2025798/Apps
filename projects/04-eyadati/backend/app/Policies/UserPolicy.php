<?php

namespace App\Policies;

use App\Models\User;

class UserPolicy
{
    use ClinicScope;

    public function viewAny(User $user): bool
    {
        return $user->isClinicAdmin();
    }

    public function view(User $user, User $model): bool
    {
        return $user->id === $model->id || $this->admin($user, $model->clinic_id);
    }

    public function create(User $user): bool
    {
        return $user->isClinicAdmin();
    }

    public function update(User $user, User $model): bool
    {
        return $this->admin($user, $model->clinic_id);
    }

    public function delete(User $user, User $model): bool
    {
        return $user->id !== $model->id && $this->admin($user, $model->clinic_id);
    }
}
