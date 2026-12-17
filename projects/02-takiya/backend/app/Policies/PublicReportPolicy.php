<?php

namespace App\Policies;

use App\Models\PublicReport;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;

class PublicReportPolicy extends StaffPolicy
{
    /** Donors see published reports that are general or addressed to them. */
    public function view(User $user, Model $model): bool
    {
        /** @var PublicReport $model */
        if ($user->isStaff()) {
            return true;
        }

        return $user->isDonor() && $model->is_published
            && ($model->donor_id === null || $model->donor_id === $user->donor?->id);
    }

    public function delete(User $user, Model $model): bool
    {
        return $user->isStaff();
    }
}
