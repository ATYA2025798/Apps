<?php

namespace App\Policies;

use App\Enums\RequestStatus;
use App\Models\BloodRequest;
use App\Models\User;

class BloodRequestPolicy
{
    use HospitalScope;

    public function viewAny(User $user): bool
    {
        return $this->dashboard($user);
    }

    public function view(User $user, BloodRequest $request): bool
    {
        return $this->adminOrStaffOf($user, $request->hospital_id);
    }

    /** Acceptance criterion §8.3: staff of a verified hospital (admins pick a verified hospital in the form). */
    public function create(User $user): bool
    {
        if ($this->admin($user)) {
            return true;
        }

        return $this->dashboard($user) && (bool) $user->hospital?->isVerified();
    }

    /** Requests are edited only through actions (cancel); the clinical fields are not changed after notifying donors. */
    public function update(User $user, BloodRequest $request): bool
    {
        return false;
    }

    public function cancel(User $user, BloodRequest $request): bool
    {
        return $request->status === RequestStatus::Open && $this->adminOrStaffOf($user, $request->hospital_id);
    }

    public function delete(User $user, BloodRequest $request): bool
    {
        return false;
    }
}
