<?php

namespace App\Policies;

use App\Models\Assessment;
use App\Models\User;

class AssessmentPolicy
{
    use Concerns;

    public function viewAny(User $user): bool
    {
        return $this->office($user) || $user->isTrainer();
    }

    public function view(User $user, Assessment $model): bool
    {
        return $this->office($user) || $this->ownsGroup($user, $model->group);
    }

    public function create(User $user): bool
    {
        return $this->admin($user) || $user->isTrainer();
    }

    public function update(User $user, Assessment $model): bool
    {
        return $this->admin($user) || $this->ownsGroup($user, $model->group);
    }

    public function delete(User $user, Assessment $model): bool
    {
        return $this->admin($user) || $this->ownsGroup($user, $model->group);
    }
}
