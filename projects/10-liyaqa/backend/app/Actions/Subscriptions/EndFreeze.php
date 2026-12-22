<?php

namespace App\Actions\Subscriptions;

use App\Enums\SubscriptionStatus;
use App\Exceptions\BusinessRuleException;
use App\Models\Subscription;
use App\Models\SubscriptionFreeze;
use App\Support\Clock;
use Illuminate\Support\Facades\DB;

/**
 * The member is back before the freeze ends (or no longer needs one that has not started): the unused days leave the
 * end date again and return to his freeze allowance. Today counts as a training day.
 */
class EndFreeze
{
    public static function current(Subscription $subscription): ?SubscriptionFreeze
    {
        return $subscription->freezes->first(fn (SubscriptionFreeze $f) => $f->to_date >= Clock::today());
    }

    /** Frozen days that were not used yet, today included. */
    public static function unusedDays(SubscriptionFreeze $freeze): int
    {
        return $freeze->days - max(0, Clock::daysBetween($freeze->from_date, Clock::today()));
    }

    public function handle(Subscription $subscription): Subscription
    {
        return DB::transaction(function () use ($subscription) {
            /** @var Subscription $sub */
            $sub = Subscription::query()->whereKey($subscription->id)->lockForUpdate()->firstOrFail();
            $freeze = self::current($sub);
            if (! $freeze || $sub->status === SubscriptionStatus::Cancelled) {
                throw new BusinessRuleException(__('liyaqa.errors.no_freeze'), 'subscription');
            }
            $today = Clock::today();
            $back = self::unusedDays($freeze);
            $oldEnd = $sub->end_date;

            $freeze->days === $back
                ? $freeze->delete()
                : $freeze->update(['to_date' => Clock::addDays($today, -1), 'days' => $freeze->days - $back]);
            $sub->unsetRelation('freezes')->update([
                'end_date' => Clock::addDays($oldEnd, -$back),
                'frozen_days_used' => max(0, $sub->frozen_days_used - $back),
                'status' => $sub->isFrozenOn($today) ? SubscriptionStatus::Frozen : SubscriptionStatus::Active,
            ]);

            // Renewals queued after this one were pushed by the freeze: bring them back with it.
            Subscription::query()->where('member_id', $sub->member_id)->whereKeyNot($sub->id)
                ->where('status', '!=', SubscriptionStatus::Cancelled->value)->where('start_date', '>', $oldEnd)->get()
                ->each(fn (Subscription $later) => $later->update([
                    'start_date' => Clock::addDays($later->start_date, -$back), 'end_date' => Clock::addDays($later->end_date, -$back),
                ]));

            return $sub->refresh();
        });
    }
}
