<?php

namespace App\Actions\Subscriptions;

use App\Enums\BookingStatus;
use App\Enums\SubscriptionStatus;
use App\Exceptions\BusinessRuleException;
use App\Models\Subscription;
use App\Models\SubscriptionFreeze;
use App\Models\User;
use App\Support\Clock;
use Illuminate\Support\Facades\DB;

/**
 * Freeze (spec §3): total frozen days never exceed the plan limit; frozen days are added to end_date;
 * an expired (or cancelled) subscription cannot be frozen. The freeze starts today or later, inside the
 * subscription period, and must not overlap another freeze. Upcoming bookings on frozen days are released
 * with their class credit refunded.
 */
class FreezeSubscription
{
    public function handle(Subscription $subscription, string $from, string $to, string $reason, ?User $by = null): SubscriptionFreeze
    {
        return DB::transaction(function () use ($subscription, $from, $to, $reason, $by) {
            /** @var Subscription $sub */
            $sub = Subscription::query()->whereKey($subscription->id)->lockForUpdate()->firstOrFail();
            $today = Clock::today();

            if (! in_array($sub->status, [SubscriptionStatus::Active, SubscriptionStatus::Frozen], true) || $sub->end_date < $today) {
                throw new BusinessRuleException(__('liyaqa.errors.freeze_not_active'), 'subscription');
            }
            if ($to < $from) {
                throw new BusinessRuleException(__('liyaqa.errors.freeze_range'), 'to_date');
            }
            if ($from < $today) {
                throw new BusinessRuleException(__('liyaqa.errors.freeze_past'), 'from_date');
            }
            if ($from < $sub->start_date || $from > $sub->end_date) {
                throw new BusinessRuleException(__('liyaqa.errors.freeze_outside'), 'from_date');
            }
            $days = Clock::daysBetween($from, $to) + 1;
            $available = $sub->freezeDaysAvailable();
            if ($days > $available) {
                throw new BusinessRuleException(__('liyaqa.errors.freeze_limit', ['available' => $available, 'requested' => $days]), 'to_date');
            }
            $overlap = $sub->freezes()->where('from_date', '<=', $to)->where('to_date', '>=', $from)->exists();
            if ($overlap) {
                throw new BusinessRuleException(__('liyaqa.errors.freeze_overlap'), 'from_date');
            }

            $freeze = $sub->freezes()->create([
                'from_date' => $from, 'to_date' => $to, 'days' => $days, 'reason' => $reason, 'created_by' => $by?->id,
            ]);

            $sub->update([
                'end_date' => Clock::addDays($sub->end_date, $days),
                'frozen_days_used' => $sub->frozen_days_used + $days,
                'status' => $from <= $today ? SubscriptionStatus::Frozen : $sub->status,
            ]);

            // Class bookings on frozen days can no longer be used (the door and new bookings refuse a frozen
            // subscription): release those seats and give the credits back, as cancelling a session does.
            $sub->bookings()->where('status', BookingStatus::Booked->value)
                ->whereHas('session', fn ($q) => $q->where('starts_at', '>', now())
                    ->whereBetween('starts_at', [Clock::dayRange($from)[0], Clock::dayRange($to)[1]]))
                ->update(['status' => BookingStatus::Cancelled->value, 'credit_refunded' => true, 'cancelled_at' => now()]);

            // Later subscriptions (renewals queued after this one) shift by the same number of days.
            Subscription::query()
                ->where('member_id', $sub->member_id)->whereKeyNot($sub->id)
                ->where('status', '!=', SubscriptionStatus::Cancelled->value)
                ->where('start_date', '>', $subscription->end_date)
                ->get()
                ->each(fn (Subscription $later) => $later->update([
                    'start_date' => Clock::addDays($later->start_date, $days),
                    'end_date' => Clock::addDays($later->end_date, $days),
                ]));

            return $freeze;
        });
    }
}
