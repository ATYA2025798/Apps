<?php

namespace App\Policies;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;

/** Supervisors examine students of their center, so they may record exams too. */
class ExamPolicy extends StudentRecordPolicy
{
    public function create(User $user): bool
    {
        return $user->canManage() || $user->isSupervisor();
    }

    public function update(User $user, Model $record): bool
    {
        return parent::update($user, $record)
            || ($user->isSupervisor() && $record->student?->circle?->center_id === $user->center_id);
    }
}
