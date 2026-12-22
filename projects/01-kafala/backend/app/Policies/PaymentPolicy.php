<?php

namespace App\Policies;

use App\Models\Delivery;
use App\Models\Payment;
use App\Models\User;
use Illuminate\Auth\Access\Response;
use Illuminate\Database\Eloquent\Model;

class PaymentPolicy extends StaffPolicy
{
    public function view(User $user, Model $model): bool
    {
        /** @var Payment $model */
        return $user->isStaff() || ($user->isSponsor() && $user->sponsor?->id === $model->sponsorship->sponsor_id);
    }

    /** Once the family has the money the payment stays: deleting it would make the month payable (and deliverable) twice. */
    public function delete(User $user, Model $model): bool|Response
    {
        /** @var Payment $model */
        if (! $user->isAdmin()) {
            return false;
        }

        return $model->deliveries()->whereIn('status', Delivery::BLOCKING_STATUSES)->exists()
            ? Response::deny(__('kafala.errors.payment_delivered'))
            : true;
    }

    /** Payments are financial records: never edited after creation (delete + re-record by admin). */
    public function update(User $user, Model $model): bool
    {
        return false;
    }
}
