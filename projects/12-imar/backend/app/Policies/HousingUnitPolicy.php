<?php

namespace App\Policies;

use App\Models\HousingUnit;
use App\Models\User;

class HousingUnitPolicy extends BasePolicy
{
    public function viewAny(User $user): bool
    {
        return $this->dashboard($user);
    }

    public function view(User $user, HousingUnit $unit): bool
    {
        return $this->visible($user, $unit);
    }

    public function create(User $user): bool
    {
        return false; // units come from the field app
    }

    public function update(User $user, HousingUnit $unit): bool
    {
        return $this->staff($user) && $this->visible($user, $unit);
    }

    /** Partners never see the owner's ID number or phone (spec §3). */
    public function viewPersonalData(User $user, HousingUnit $unit): bool
    {
        return $this->staff($user) && $this->visible($user, $unit);
    }

    public function delete(User $user, HousingUnit $unit): bool
    {
        return $this->admin($user) && ! $unit->case()->exists();
    }
}
