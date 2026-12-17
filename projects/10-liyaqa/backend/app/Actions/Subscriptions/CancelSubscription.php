<?php

namespace App\Actions\Subscriptions;

use App\Enums\BookingStatus;
use App\Enums\SubscriptionStatus;
use App\Exceptions\BusinessRuleException;
use App\Models\Subscription;
use Illuminate\Support\Facades\DB;

/** Cancel a subscription (admin/reception). Future bookings made with it are cancelled with their credit refunded. */
class CancelSubscription
{
    public function handle(Subscription $subscription, ?string $reason = null): Subscription
    {
        if ($subscription->status === SubscriptionStatus::Cancelled) {
            throw new BusinessRuleException(__('liyaqa.errors.already_cancelled'), 'subscription');
        }

        return DB::transaction(function () use ($subscription, $reason) {
            $subscription->update([
                'status' => SubscriptionStatus::Cancelled,
                'cancelled_at' => now(),
                'notes' => trim(($subscription->notes ? $subscription->notes.' · ' : '').($reason ?? '')) ?: null,
            ]);
            $subscription->bookings()->where('status', BookingStatus::Booked->value)
                ->whereHas('session', fn ($q) => $q->where('starts_at', '>', now()))
                ->update(['status' => BookingStatus::Cancelled->value, 'credit_refunded' => true, 'cancelled_at' => now()]);

            return $subscription->refresh();
        });
    }
}
