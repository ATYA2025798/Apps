<?php

namespace App\Policies;

use App\Models\User;

/** Sections and their hours: admin only (reception sees them in the scanner, via the API). */
class SectionPolicy extends StaffPolicy
{
    public function viewAny(User $user): bool
    {
        return false;
    }

    public function view(User $user, mixed $model): bool
    {
        return false;
    }
}
