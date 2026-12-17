<?php

namespace App\Policies;

use App\Models\Student;
use App\Models\User;

class StudentPolicy
{
    use Concerns;

    public function viewAny(User $user): bool
    {
        return $this->office($user);
    }

    public function view(User $user, Student $model): bool
    {
        return $this->office($user) || ($user->isStudent() && $model->user_id === $user->id);
    }

    public function create(User $user): bool
    {
        return $this->office($user);
    }

    public function update(User $user, Student $model): bool
    {
        return $this->office($user);
    }

    public function delete(User $user, Student $model): bool
    {
        return $this->admin($user) && ! $model->enrollments()->exists();
    }
}
