<?php

namespace App\Domain;

use App\Enums\DenyReason;
use App\Enums\SectionKind;
use App\Support\Clock;
use Carbon\CarbonInterface;

/**
 * Door rule (spec §3): entry is allowed only when an active subscription covers the day,
 * the scanning section matches the member's section (a mixed section accepts everyone),
 * and that section is open now. Pure function over plain data — the Flutter scanner
 * implements the same rule for offline decisions (lib/features/reception/data/access_rules.dart).
 *
 * $subscriptions: list of ['id'=>int,'status'=>string,'start_date'=>Y-m-d,'end_date'=>Y-m-d,'freezes'=>[[from,to],...]]
 */
final class AccessRules
{
    /**
     * @param  array{id: int, is_active: bool, section_id: int}|null  $member
     * @param  list<array{id: int, status: string, start_date: string, end_date: string, freezes?: list<array{0: string, 1: string}>}>  $subscriptions
     * @param  array{id: int, kind: string, hours: OpeningHours}  $section
     */
    public static function evaluate(?array $member, array $subscriptions, array $section, CarbonInterface $at): AccessDecision
    {
        if ($member === null) {
            return AccessDecision::deny(DenyReason::UnknownCard);
        }
        if (! $member['is_active']) {
            return AccessDecision::deny(DenyReason::InactiveMember);
        }

        $date = Clock::today($at);
        $live = array_values(array_filter($subscriptions, fn ($s) => $s['status'] !== 'cancelled'));
        $covering = array_values(array_filter($live, fn ($s) => $s['start_date'] <= $date && $s['end_date'] >= $date));

        if ($covering === []) {
            $cancelledCovering = array_filter($subscriptions, fn ($s) => $s['status'] === 'cancelled' && $s['start_date'] <= $date && $s['end_date'] >= $date);
            if ($cancelledCovering !== []) {
                return AccessDecision::deny(DenyReason::Cancelled);
            }
            if (array_filter($live, fn ($s) => $s['start_date'] > $date) !== []) {
                return AccessDecision::deny(DenyReason::NotStarted);
            }
            $past = array_filter($live, fn ($s) => $s['end_date'] < $date);
            if ($past !== []) {
                $last = max(array_column($past, 'end_date'));

                return AccessDecision::deny(DenyReason::Expired, null, $last);
            }

            return AccessDecision::deny(DenyReason::NoSubscription);
        }

        usort($covering, fn ($a, $b) => strcmp($b['end_date'], $a['end_date']));
        $sub = $covering[0];

        if ($sub['status'] === 'expired') {
            return AccessDecision::deny(DenyReason::Expired, $sub['id'], $sub['end_date']);
        }
        if (self::frozenOn($sub, $date)) {
            return AccessDecision::deny(DenyReason::Frozen, $sub['id'], $sub['end_date']);
        }
        if ($member['section_id'] !== $section['id'] && $section['kind'] !== SectionKind::Mixed->value) {
            return AccessDecision::deny(DenyReason::WrongSection, $sub['id'], $sub['end_date']);
        }
        if (! $section['hours']->isOpenAt($at)) {
            return AccessDecision::deny(DenyReason::OutsideHours, $sub['id'], $sub['end_date']);
        }

        return new AccessDecision(true, null, $sub['id'], $sub['end_date'], Clock::daysBetween($date, $sub['end_date']) + 1);
    }

    /** @param array{status: string, freezes?: list<array{0: string, 1: string}>} $sub */
    public static function frozenOn(array $sub, string $date): bool
    {
        foreach ($sub['freezes'] ?? [] as [$from, $to]) {
            if ($from <= $date && $to >= $date) {
                return true;
            }
        }

        return $sub['status'] === 'frozen' && ($sub['freezes'] ?? []) === [];
    }
}
