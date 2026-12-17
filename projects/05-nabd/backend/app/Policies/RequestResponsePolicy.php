<?php

namespace App\Policies;

use App\Models\RequestResponse;
use App\Models\User;

class RequestResponsePolicy
{
    use HospitalScope;

    public function viewAny(User $user): bool
    {
        return $this->dashboard($user);
    }

    public function view(User $user, RequestResponse $response): bool
    {
        return $this->adminOrStaffOf($user, $response->request?->hospital_id)
            || ($user->isDonor() && $response->donor?->user_id === $user->id);
    }

    /** Mark arrived / confirm donation / no-show. */
    public function update(User $user, RequestResponse $response): bool
    {
        return $this->adminOrStaffOf($user, $response->request?->hospital_id);
    }

    public function delete(User $user, RequestResponse $response): bool
    {
        return false;
    }
}
