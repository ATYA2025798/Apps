<?php

namespace App\Policies;

use App\Models\Attendance;
use App\Models\User;

class AttendancePolicy
{
    use Concerns;

    public function viewAny(User $user): bool
    {
        return $this->office($user) || $user->isTrainer();
    }

    public function view(User $user, Attendance $model): bool
    {
        return $this->office($user) || $this->ownsGroup($user, $model->session?->group);
    }

    public function create(User $user): bool
    {
        return false;
    }

    public function update(User $user, Attendance $model): bool
    {
        return $this->admin($user) || $this->ownsGroup($user, $model->session?->group);
    }

    public function delete(User $user, Attendance $model): bool
    {
        return $this->admin($user);
    }
}
