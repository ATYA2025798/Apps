<?php

namespace App\Policies;

use App\Models\User;

/** Admin manages everyone; center managers manage teachers/parents/supervisors of their own center. */
class UserPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->canManage();
    }

    public function view(User $user, User $model): bool
    {
        return $user->isAdmin() || $user->is($model) || ($user->isCenterManager() && $this->inCenter($user, $model));
    }

    public function create(User $user): bool
    {
        return $user->canManage();
    }

    public function update(User $user, User $model): bool
    {
        if ($user->isAdmin()) {
            return true;
        }

        return $user->isCenterManager() && $this->inCenter($user, $model) && ! $model->isAdmin() && ! $model->isCenterManager();
    }

    public function delete(User $user, User $model): bool
    {
        return ! $user->is($model) && $this->update($user, $model);
    }

    public function deleteAny(User $user): bool
    {
        return $user->isAdmin();
    }

    /** Parents have no center: a manager reaches them through their children. */
    private function inCenter(User $manager, User $model): bool
    {
        if ($model->center_id !== null) {
            return $model->center_id === $manager->center_id;
        }

        return $model->children()->whereHas('circle', fn ($q) => $q->where('center_id', $manager->center_id))->exists()
            || ($model->isParent() && ! $model->children()->exists());
    }
}
