<?php

namespace App\Policies;

use App\Models\Trainer;
use App\Models\User;

class TrainerPolicy
{
    use Concerns;

    public function viewAny(User $user): bool
    {
        return $this->office($user);
    }

    public function view(User $user, Trainer $model): bool
    {
        return $this->office($user) || ($user->isTrainer() && $user->trainer?->id === $model->id);
    }

    public function create(User $user): bool
    {
        return $this->admin($user);
    }

    public function update(User $user, Trainer $model): bool
    {
        return $this->admin($user);
    }

    public function delete(User $user, Trainer $model): bool
    {
        return $this->admin($user) && ! $model->groups()->exists();
    }
}
