<?php

namespace App\Http\Resources;

use App\Domain\Eligibility\Eligibility;
use App\Enums\Component;
use App\Models\Donor;
use App\Support\Settings;
use Carbon\CarbonImmutable;

/** Eligibility payload shared by the profile and `GET donor/eligibility`. */
final class EligibilityResource
{
    /** @return array<string, mixed> */
    public static function payload(Donor $donor): array
    {
        $next = Eligibility::nextEligibleAt($donor);
        $daysLeft = Eligibility::daysLeft($donor);
        $last = $donor->lastDonatedOn();
        $total = $next && $last ? (int) CarbonImmutable::parse($last, 'UTC')->diffInDays($next) : 0;

        return [
            'eligible' => $daysLeft === 0,
            'next_eligible_at' => $next?->toDateString(),
            'days_left' => $daysLeft,
            'waiting_days_total' => $total,
            'last_donation_on' => $last,
            'waiting_days' => [
                Component::Whole->value => Settings::waitingDays(Component::Whole),
                Component::Platelets->value => Settings::waitingDays(Component::Platelets),
                Component::Plasma->value => Settings::waitingDays(Component::Plasma),
            ],
            'disclaimer' => __('nabd.disclaimer'),
        ];
    }
}
