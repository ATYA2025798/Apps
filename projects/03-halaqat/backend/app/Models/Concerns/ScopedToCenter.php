<?php

namespace App\Models\Concerns;

use App\Models\User;
use Illuminate\Database\Eloquent\Builder;

/** Records that belong to a center: admins see all, center staff only theirs, teachers their own circles. */
trait ScopedToCenter
{
    abstract protected static function centerColumn(): string;

    public function scopeVisibleTo(Builder $query, User $user): Builder
    {
        return match (true) {
            $user->isAdmin() => $query,
            $user->isCenterStaff() => $query->where(static::centerColumn(), $user->center_id),
            $user->isTeacher() => $query->where('teacher_id', $user->id),
            default => $query->whereRaw('1 = 0'),
        };
    }
}
