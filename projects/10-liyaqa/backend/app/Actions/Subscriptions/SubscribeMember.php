<?php

namespace App\Actions\Subscriptions;

use App\Enums\SubscriptionStatus;
use App\Exceptions\BusinessRuleException;
use App\Models\Member;
use App\Models\Plan;
use App\Models\Subscription;
use App\Models\User;
use App\Support\Clock;
use Illuminate\Support\Facades\DB;

/**
 * New subscription or renewal (spec §3): starts the day after the current subscription ends when one is
 * still running (today or later), otherwise today. end_date = start + duration − 1 (inclusive).
 */
class SubscribeMember
{
    public function handle(Member $member, Plan $plan, ?User $by = null, int $discountMinor = 0, ?int $priceMinor = null, ?string $notes = null): Subscription
    {
        if (! $plan->is_active) {
            throw new BusinessRuleException(__('liyaqa.errors.plan_inactive'), 'plan_id');
        }
        if (! $member->is_active || $member->trashed()) {
            throw new BusinessRuleException(__('liyaqa.errors.member_inactive'), 'member_id');
        }
        $price = $priceMinor ?? $plan->price_minor;
        if ($discountMinor < 0 || $discountMinor > $price) {
            throw new BusinessRuleException(__('liyaqa.errors.invalid_discount'), 'discount');
        }

        return DB::transaction(function () use ($member, $plan, $by, $discountMinor, $price, $notes) {
            Member::query()->whereKey($member->id)->lockForUpdate()->first();
            $start = self::nextStartDate($member);

            return Subscription::create([
                'member_id' => $member->id,
                'plan_id' => $plan->id,
                'start_date' => $start,
                'end_date' => Clock::addDays($start, $plan->duration_days - 1),
                'status' => SubscriptionStatus::Active,
                'price_minor' => $price,
                'discount_minor' => $discountMinor,
                'currency' => $plan->currency,
                'notes' => $notes,
                'created_by' => $by?->id,
            ]);
        });
    }

    public static function nextStartDate(Member $member, ?string $today = null): string
    {
        $today ??= Clock::today();
        $runningEnd = $member->subscriptions()
            ->whereIn('status', [SubscriptionStatus::Active->value, SubscriptionStatus::Frozen->value])
            ->where('end_date', '>=', $today)
            ->max('end_date');

        return $runningEnd ? Clock::addDays(substr((string) $runningEnd, 0, 10), 1) : $today;
    }
}
