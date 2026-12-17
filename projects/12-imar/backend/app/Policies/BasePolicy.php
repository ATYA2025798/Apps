<?php

namespace App\Policies;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;

/**
 * Shared helpers. Row-level visibility always goes through the model's `visibleTo` scope, so the dashboard
 * lists, the API and the policies agree on who sees what (engineer: his areas · reviewer: his areas ·
 * partner: cases assigned to his organisation · admin: all).
 */
abstract class BasePolicy
{
    protected function staff(User $user): bool
    {
        return $user->is_active && ($user->isAdmin() || $user->isReviewer());
    }

    protected function dashboard(User $user): bool
    {
        return $user->is_active && ($user->isAdmin() || $user->isReviewer() || ($user->isPartner() && $user->partner_id !== null));
    }

    protected function admin(User $user): bool
    {
        return $user->is_active && $user->isAdmin();
    }

    protected function visible(User $user, Model $model): bool
    {
        return $user->is_active && $model::query()->visibleTo($user)->whereKey($model->getKey())->exists();
    }
}
