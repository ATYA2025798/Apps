<?php

namespace App\Policies;

use App\Models\Member;
use App\Models\User;

/** Staff manage members; a member sees only himself; a trainer only the members assigned to him (spec §8). */
class MemberPolicy extends StaffPolicy
{
    protected array $receptionWrites = ['create', 'update'];

    public function view(User $user, mixed $model): bool
    {
        /** @var Member $model */
        return $user->isReception()
            || ($user->isMember() && $model->user_id === $user->id)
            || $user->trains($model);
    }

    /** Trainer-owned data (measurements, workout plan) for this member. */
    public function train(User $user, Member $member): bool
    {
        return $user->trains($member);
    }
}
