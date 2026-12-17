<?php

namespace App\Policies;

use App\Models\User;
use App\Models\Video;
use Illuminate\Database\Eloquent\Model;

class VideoPolicy extends StaffPolicy
{
    public function view(User $user, Model $model): bool
    {
        /** @var Video $model */
        if ($user->isStaff() || $model->uploaded_by === $user->id) {
            return true;
        }
        $delivery = $model->delivery;

        return $delivery !== null && $user->can('view', $delivery);
    }

    public function create(User $user): bool
    {
        return $user->isAgent();
    }
}
