<?php

namespace App\Policies;

use App\Models\Building;
use App\Models\User;

class BuildingPolicy extends BasePolicy
{
    public function viewAny(User $user): bool
    {
        return $this->dashboard($user);
    }

    public function view(User $user, Building $building): bool
    {
        return $this->visible($user, $building);
    }

    public function create(User $user): bool
    {
        return $this->admin($user);
    }

    /** Reviewers correct location / landmark mistakes in their areas. */
    public function update(User $user, Building $building): bool
    {
        return $this->staff($user) && $this->visible($user, $building);
    }

    public function delete(User $user, Building $building): bool
    {
        return $this->admin($user) && ! $building->units()->exists();
    }
}
