<?php

namespace App\Policies;

use App\Models\Course;
use App\Models\User;

class CoursePolicy
{
    use Concerns;

    public function viewAny(User $user): bool
    {
        return $this->office($user) || $user->isTrainer();
    }

    public function view(User $user, Course $model): bool
    {
        return $this->office($user) || $user->isTrainer();
    }

    public function create(User $user): bool
    {
        return $this->admin($user);
    }

    public function update(User $user, Course $model): bool
    {
        return $this->admin($user);
    }

    public function delete(User $user, Course $model): bool
    {
        return $this->admin($user) && ! $model->groups()->exists();
    }
}
