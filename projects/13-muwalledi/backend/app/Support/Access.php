<?php

namespace App\Support;

use App\Models\Subscriber;
use App\Models\User;

/** Who may see one subscriber's documents: staff, the subscriber himself, or the collector of his line. */
final class Access
{
    public static function canSeeSubscriber(User $user, ?Subscriber $subscriber): bool
    {
        if (! $subscriber || ! $user->is_active) {
            return false;
        }
        if ($user->isStaff()) {
            return true;
        }
        if ($user->isSubscriber()) {
            return (int) $subscriber->user_id === (int) $user->id;
        }

        return $subscriber->isCollectorOf($user);
    }
}
