<?php

namespace App\Policies;

use App\Models\Grade;
use App\Models\User;

class GradePolicy
{
    use Concerns;

    public function viewAny(User $user): bool
    {
        return $this->office($user) || $user->isTrainer();
    }

    public function view(User $user, Grade $model): bool
    {
        return $this->office($user) || $this->ownsGroup($user, $model->assessment?->group);
    }

    public function create(User $user): bool
    {
        return $this->admin($user) || $user->isTrainer();
    }

    public function update(User $user, Grade $model): bool
    {
        return $this->admin($user) || $this->ownsGroup($user, $model->assessment?->group);
    }

    public function delete(User $user, Grade $model): bool
    {
        return $this->admin($user) || $this->ownsGroup($user, $model->assessment?->group);
    }
}
