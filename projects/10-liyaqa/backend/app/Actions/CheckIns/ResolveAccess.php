<?php

namespace App\Actions\CheckIns;

use App\Domain\AccessDecision;
use App\Domain\AccessRules;
use App\Models\Member;
use App\Models\Section;
use App\Support\Clock;
use Carbon\CarbonInterface;

/** Server-side door decision: loads the member (by QR token or id) and applies AccessRules at $at. */
class ResolveAccess
{
    /** @return array{0: ?Member, 1: AccessDecision} */
    public function handle(?string $qrToken, ?int $memberId, Section $section, CarbonInterface $at): array
    {
        $member = Member::withTrashed()->with('subscriptions.freezes')
            ->when($qrToken, fn ($q) => $q->where('qr_token', $qrToken))
            ->when(! $qrToken, fn ($q) => $q->whereKey($memberId ?? 0))
            ->first();

        $decision = AccessRules::evaluate(
            $member?->accessSnapshot(),
            $member ? self::asOf($member->subscriptionSnapshots(), Clock::today($at)) : [],
            $section->snapshot(),
            $at,
        );

        return [$member, $decision];
    }

    /**
     * A scan may be uploaded after midnight, when the daily job has already marked the subscription as ended.
     * On the day of the scan itself it was still running.
     *
     * @param  list<array<string, mixed>>  $subscriptions
     * @return list<array<string, mixed>>
     */
    private static function asOf(array $subscriptions, string $date): array
    {
        $today = Clock::today();

        return array_map(fn (array $s) => $s['status'] === 'expired' && $s['end_date'] < $today && $s['end_date'] >= $date
            ? ['status' => 'active'] + $s : $s, $subscriptions);
    }
}
