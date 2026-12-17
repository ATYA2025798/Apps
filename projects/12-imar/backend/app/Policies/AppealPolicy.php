<?php

namespace App\Policies;

use App\Models\Appeal;
use App\Models\User;

class AppealPolicy extends BasePolicy
{
    public function viewAny(User $user): bool
    {
        return $this->dashboard($user);
    }

    public function view(User $user, Appeal $appeal): bool
    {
        return $this->visible($user, $appeal);
    }

    public function create(User $user): bool
    {
        return false; // owners appeal from the app
    }

    public function update(User $user, Appeal $appeal): bool
    {
        return false;
    }

    public function respond(User $user, Appeal $appeal): bool
    {
        return $this->staff($user) && $this->visible($user, $appeal);
    }

    public function delete(User $user, Appeal $appeal): bool
    {
        return false;
    }
}
