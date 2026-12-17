<?php

namespace App\Policies;

use App\Models\CaseFile;
use App\Models\User;

class CaseFilePolicy extends BasePolicy
{
    public function viewAny(User $user): bool
    {
        return $this->dashboard($user);
    }

    public function view(User $user, CaseFile $case): bool
    {
        return $this->visible($user, $case);
    }

    public function create(User $user): bool
    {
        return false; // opened automatically by the first assessment
    }

    public function update(User $user, CaseFile $case): bool
    {
        return $this->admin($user);
    }

    public function issueAccessCode(User $user, CaseFile $case): bool
    {
        return $this->staff($user) && $this->visible($user, $case);
    }

    public function delete(User $user, CaseFile $case): bool
    {
        return false;
    }
}
