<?php

namespace App\Policies;

use App\Enums\DeliveryStatus;
use App\Models\Delivery;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;

class DeliveryPolicy extends StaffPolicy
{
    /** Staff: all. Agent: deliveries he recorded. Sponsor: approved deliveries of his own sponsorships. */
    public function view(User $user, Model $model): bool
    {
        /** @var Delivery $model */
        if ($user->isStaff()) {
            return true;
        }
        if ($user->isAgent()) {
            return $model->session->agent_id === $user->id;
        }
        if ($user->isSponsor()) {
            return $model->status === DeliveryStatus::Approved
                && $user->sponsor?->id === $model->sponsorship->sponsor_id;
        }

        return false;
    }

    /** Deliveries are created by agents through the API, not in the dashboard. */
    public function create(User $user): bool
    {
        return false;
    }

    public function attachVideo(User $user, Delivery $delivery): bool
    {
        return $user->isAgent() && $delivery->session->agent_id === $user->id;
    }

    /** A delivery whose video never arrives (lost phone) must not wait forever: it can be refused, not approved. */
    public function reject(User $user, Delivery $delivery): bool
    {
        return $user->isStaff() && in_array($delivery->status, [DeliveryStatus::Uploaded, DeliveryStatus::PendingUpload], true);
    }

    public function review(User $user, Delivery $delivery): bool
    {
        return $user->isStaff() && $delivery->status === DeliveryStatus::Uploaded;
    }
}
