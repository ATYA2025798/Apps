<?php

namespace App\Policies;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;

/**
 * Records hanging off a student (recitations, attendance, exams, plans):
 * view = can view the student; write = admin / center manager of the student's center; supervisors may record exams.
 */
abstract class StudentRecordPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isAdmin() || $user->isCenterStaff();
    }

    public function view(User $user, Model $record): bool
    {
        return (new StudentPolicy)->view($user, $record->student);
    }

    public function create(User $user): bool
    {
        return $user->canManage();
    }

    public function update(User $user, Model $record): bool
    {
        return (new StudentPolicy)->update($user, $record->student);
    }

    public function delete(User $user, Model $record): bool
    {
        return $this->update($user, $record);
    }

    public function deleteAny(User $user): bool
    {
        return $user->canManage();
    }
}
