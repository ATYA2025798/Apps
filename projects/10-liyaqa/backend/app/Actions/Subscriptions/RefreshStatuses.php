<?php

namespace App\Actions\Subscriptions;

use App\Enums\SubscriptionStatus;
use App\Models\Subscription;
use App\Support\Clock;

/**
 * Daily job (spec §3 "انتهاء الاشتراك يُحدَّث يومياً"): active/frozen past end_date → expired;
 * frozen with no freeze covering today → active; active with a freeze covering today → frozen.
 *
 * @return array{expired: int, frozen: int, unfrozen: int}
 */
class RefreshStatuses
{
    public function handle(?string $today = null): array
    {
        $today ??= Clock::today();
        $out = ['expired' => 0, 'frozen' => 0, 'unfrozen' => 0];

        Subscription::query()
            ->whereIn('status', [SubscriptionStatus::Active->value, SubscriptionStatus::Frozen->value])
            ->where('end_date', '<', $today)
            ->each(function (Subscription $s) use (&$out) {
                $s->update(['status' => SubscriptionStatus::Expired]);
                $out['expired']++;
            });

        Subscription::query()->with('freezes')
            ->whereIn('status', [SubscriptionStatus::Active->value, SubscriptionStatus::Frozen->value])
            ->where('end_date', '>=', $today)
            ->whereHas('freezes')
            ->each(function (Subscription $s) use ($today, &$out) {
                $frozen = $s->isFrozenOn($today);
                if ($frozen && $s->status === SubscriptionStatus::Active) {
                    $s->update(['status' => SubscriptionStatus::Frozen]);
                    $out['frozen']++;
                } elseif (! $frozen && $s->status === SubscriptionStatus::Frozen) {
                    $s->update(['status' => SubscriptionStatus::Active]);
                    $out['unfrozen']++;
                }
            });

        return $out;
    }
}
