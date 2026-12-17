<?php

namespace App\Policies;

use App\Models\QuarterlyReport;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;

class QuarterlyReportPolicy extends StaffPolicy
{
    public function view(User $user, Model $model): bool
    {
        /** @var QuarterlyReport $model */
        return $user->isStaff() || ($user->isSponsor() && $user->sponsor
            && $model->orphan->sponsorships()->where('sponsor_id', $user->sponsor->id)->exists());
    }
}
