<?php

namespace App\Policies;

use App\Models\Area;
use App\Models\User;

class AreaPolicy extends BasePolicy
{
    public function viewAny(User $user): bool
    {
        return $this->staff($user);
    }

    public function view(User $user, Area $area): bool
    {
        return $this->staff($user) && $this->visible($user, $area);
    }

    public function create(User $user): bool
    {
        return $this->admin($user);
    }

    public function update(User $user, Area $area): bool
    {
        return $this->admin($user);
    }

    public function delete(User $user, Area $area): bool
    {
        return $this->admin($user) && ! $area->buildings()->exists();
    }
}
