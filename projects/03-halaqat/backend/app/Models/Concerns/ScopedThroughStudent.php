<?php

namespace App\Models\Concerns;

use App\Models\Student;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;

/** Records of a student are visible to whoever may see the student. */
trait ScopedThroughStudent
{
    public function scopeVisibleTo(Builder $query, User $user): Builder
    {
        return $user->isAdmin() ? $query : $query->whereIn('student_id', Student::query()->visibleTo($user)->select('id'));
    }
}
