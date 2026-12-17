<?php

namespace App\Policies;

use App\Models\GroupSession;
use App\Models\User;

class GroupSessionPolicy
{
    use Concerns;

    public function viewAny(User $user): bool
    {
        return $this->office($user) || $user->isTrainer();
    }

    public function view(User $user, GroupSession $model): bool
    {
        return $this->office($user) || $this->ownsGroup($user, $model->group);
    }

    public function create(User $user): bool
    {
        return $this->admin($user);
    }

    public function update(User $user, GroupSession $model): bool
    {
        return $this->admin($user) || $this->ownsGroup($user, $model->group);
    }

    public function delete(User $user, GroupSession $model): bool
    {
        return $this->admin($user) && ! $model->attendances()->exists();
    }

    /** Open/close the session, show the QR, take manual attendance. */
    public function run(User $user, GroupSession $model): bool
    {
        return $this->admin($user) || $this->ownsGroup($user, $model->group);
    }
}
