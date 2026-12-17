<?php

namespace App\Policies;

use App\Models\Group;
use App\Models\User;

class GroupPolicy
{
    use Concerns;

    public function viewAny(User $user): bool
    {
        return $this->office($user) || $user->isTrainer();
    }

    public function view(User $user, Group $model): bool
    {
        return $this->office($user) || $this->ownsGroup($user, $model);
    }

    public function create(User $user): bool
    {
        return $this->admin($user);
    }

    public function update(User $user, Group $model): bool
    {
        return $this->admin($user);
    }

    public function delete(User $user, Group $model): bool
    {
        return $this->admin($user) && ! $model->enrollments()->exists();
    }

    /** Issue certificates for the group (bulk). */
    public function issueCertificates(User $user, Group $model): bool
    {
        return $this->office($user);
    }
}
