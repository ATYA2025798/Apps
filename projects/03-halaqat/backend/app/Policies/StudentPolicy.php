<?php

namespace App\Policies;

use App\Models\Student;
use App\Models\User;

/**
 * admin: all · center_manager: manage own center · supervisor: view own center · teacher: view own circle · parent: view own children.
 */
class StudentPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isAdmin() || $user->isCenterStaff() || $user->isTeacher() || $user->isParent();
    }

    public function view(User $user, Student $student): bool
    {
        return match (true) {
            $user->isAdmin() => true,
            $user->isCenterStaff() => $student->circle !== null && $student->circle->center_id === $user->center_id,
            $user->isTeacher() && $student->circle?->teacher_id === $user->id => true,
            $user->isParent() && $student->parent_id === $user->id => true,
            default => false,
        };
    }

    public function create(User $user): bool
    {
        return $user->canManage();
    }

    public function update(User $user, Student $student): bool
    {
        return $user->isAdmin()
            || ($user->isCenterManager() && ($student->circle === null || $student->circle->center_id === $user->center_id));
    }

    public function delete(User $user, Student $student): bool
    {
        return $this->update($user, $student);
    }

    public function deleteAny(User $user): bool
    {
        return $user->canManage();
    }

    /** Record recitations / attendance for this student. */
    public function teach(User $user, Student $student): bool
    {
        return $user->isAdmin()
            || ($user->isTeacher() && $student->circle?->teacher_id === $user->id)
            || ($user->isCenterManager() && $student->circle?->center_id === $user->center_id);
    }
}
