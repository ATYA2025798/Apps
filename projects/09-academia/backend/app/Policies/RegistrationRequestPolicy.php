<?php

namespace App\Policies;

use App\Models\RegistrationRequest;
use App\Models\User;

class RegistrationRequestPolicy
{
    use Concerns;

    public function viewAny(User $user): bool
    {
        return $this->office($user);
    }

    public function view(User $user, RegistrationRequest $model): bool
    {
        return $this->office($user);
    }

    public function create(User $user): bool
    {
        return false;
    }

    public function update(User $user, RegistrationRequest $model): bool
    {
        return $this->office($user);
    }

    public function delete(User $user, RegistrationRequest $model): bool
    {
        return $this->admin($user);
    }
}
