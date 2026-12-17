<?php

namespace App\Domain\Eligibility;

use App\Enums\Component;
use App\Models\Donor;
use App\Support\Clock;
use App\Support\Settings;
use Carbon\CarbonImmutable;

/**
 * Guidance-only donation eligibility: the next allowed date is the latest of
 * (each confirmed donation's date + the waiting days of that donation's component), and the
 * self-reported last donation (donors.last_donation_at + waiting days of its component, whole if unknown).
 * The blood bank always has the final word.
 */
final class Eligibility
{
    public static function nextEligibleAt(Donor $donor): ?CarbonImmutable
    {
        $next = null;

        if ($donor->last_donation_at) {
            $component = $donor->last_donation_component ?? Component::Whole;
            $next = self::day($donor->last_donation_at)->addDays(Settings::waitingDays($component));
        }

        $donations = $donor->relationLoaded('confirmedDonations')
            ? $donor->confirmedDonations
            : $donor->confirmedDonations()->get();

        foreach ($donations as $donation) {
            $candidate = self::day($donation->donated_on)->addDays(Settings::waitingDays($donation->component));
            if ($next === null || $candidate->greaterThan($next)) {
                $next = $candidate;
            }
        }

        return $next;
    }

    public static function isEligible(Donor $donor, ?CarbonImmutable $at = null): bool
    {
        $next = self::nextEligibleAt($donor);

        return $next === null || $next->lessThanOrEqualTo(self::today($at));
    }

    /** Whole days left until eligible (0 when eligible now). */
    public static function daysLeft(Donor $donor, ?CarbonImmutable $at = null): int
    {
        $next = self::nextEligibleAt($donor);
        $today = self::today($at);
        if ($next === null || $next->lessThanOrEqualTo($today)) {
            return 0;
        }

        return (int) $today->diffInDays($next);
    }

    /** Dates are calendar days (no time zone): compare them as UTC midnights. */
    private static function day(mixed $date): CarbonImmutable
    {
        $string = $date instanceof \DateTimeInterface ? $date->format('Y-m-d') : substr((string) $date, 0, 10);

        return CarbonImmutable::parse($string, 'UTC');
    }

    /** "Today" is the Gaza calendar day unless a moment is given. */
    private static function today(?CarbonImmutable $at): CarbonImmutable
    {
        return self::day($at ? $at->setTimezone(Clock::TZ) : Clock::now());
    }
}
