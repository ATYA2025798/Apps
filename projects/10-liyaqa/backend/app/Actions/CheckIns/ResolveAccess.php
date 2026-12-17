<?php

namespace App\Actions\CheckIns;

use App\Domain\AccessDecision;
use App\Domain\AccessRules;
use App\Models\Member;
use App\Models\Section;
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
            $member ? $member->subscriptionSnapshots() : [],
            $section->snapshot(),
            $at,
        );

        return [$member, $decision];
    }
}
