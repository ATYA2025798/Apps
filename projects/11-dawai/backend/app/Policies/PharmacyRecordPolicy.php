<?php

namespace App\Policies;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;

/** Read-only pharmacy records (stock movements, dispenses): admin sees all, staff their own pharmacy. */
class PharmacyRecordPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isAdmin() || $user->isStaff();
    }

    public function view(User $user, Model $model): bool
    {
        return $user->isAdmin() || ($user->isStaff() && (int) $model->getAttribute('pharmacy_id') === (int) $user->pharmacy_id);
    }

    public function create(User $user): bool
    {
        return false;
    }

    public function update(User $user, Model $model): bool
    {
        return false;
    }

    public function delete(User $user, Model $model): bool
    {
        return false;
    }
}
