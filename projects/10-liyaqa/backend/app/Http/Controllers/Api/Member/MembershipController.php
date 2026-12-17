<?php

namespace App\Http\Controllers\Api\Member;

use App\Domain\AccessRules;
use App\Http\Controllers\Controller;
use App\Http\Resources\MemberCardResource;
use App\Http\Resources\SubscriptionResource;
use App\Support\Clock;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** GET /me/membership — card (QR) + current subscription + what the door would say right now. */
class MembershipController extends Controller
{
    use CurrentMember;

    public function show(Request $request): JsonResponse
    {
        $member = $this->member($request)->load(['section', 'subscriptions.freezes', 'subscriptions.plan']);
        $today = Clock::today();
        $current = $member->subscriptions->filter(fn ($s) => $s->status->value !== 'cancelled' && $s->start_date <= $today && $s->end_date >= $today)
            ->sortByDesc('end_date')->first();
        $latest = $current ?? $member->subscriptions->filter(fn ($s) => $s->status->value !== 'cancelled')->sortByDesc('end_date')->first();
        $upcoming = $member->subscriptions->filter(fn ($s) => $s->status->value !== 'cancelled' && $s->start_date > $today)->sortBy('start_date')->first();
        $door = AccessRules::evaluate($member->accessSnapshot(), $member->subscriptionSnapshots(), $member->section->snapshot(), now());

        return response()->json(['data' => [
            'card' => new MemberCardResource($member),
            'subscription' => $latest ? new SubscriptionResource($latest) : null,
            'upcoming' => $upcoming ? new SubscriptionResource($upcoming) : null,
            'door_now' => $door->toArray(),
            'section_hours' => $member->section->hours()->hours,
        ]]);
    }
}
