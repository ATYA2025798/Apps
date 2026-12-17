<?php

namespace App\Policies;

use App\Models\Partner;
use App\Models\User;

class PartnerPolicy extends BasePolicy
{
    public function viewAny(User $user): bool
    {
        return $this->dashboard($user);
    }

    public function view(User $user, Partner $partner): bool
    {
        return $this->visible($user, $partner);
    }

    public function create(User $user): bool
    {
        return $this->admin($user);
    }

    public function update(User $user, Partner $partner): bool
    {
        return $this->admin($user);
    }

    public function delete(User $user, Partner $partner): bool
    {
        return $this->admin($user) && ! $partner->allocations()->exists() && ! $partner->cases()->exists();
    }
}
