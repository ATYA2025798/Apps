<?php

namespace App\Http\Controllers\Api\Reception;

use App\Enums\SubscriptionStatus;
use App\Http\Controllers\Controller;
use App\Http\Resources\ReceptionMemberResource;
use App\Models\Member;
use App\Support\Clock;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/**
 * GET /reception/members?updated_since=&per_page= — the offline scanner's local copy.
 * Ordered by (updated_at, id); with updated_since, soft-deleted members are included as deleted=true.
 * Any subscription / freeze change touches the member, so it re-appears in the next delta.
 */
class MemberController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $data = $request->validate([
            'updated_since' => ['nullable', 'date'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:1000'],
        ]);
        $since = isset($data['updated_since']) ? CarbonImmutable::parse($data['updated_since'])->utc() : null;
        $cutoff = Clock::addDays(Clock::today(), -60);

        $members = Member::query()
            // >= : a change in the same second as the last pull is sent again rather than lost
            ->when($since, fn ($q) => $q->withTrashed()->where('updated_at', '>=', $since))
            ->with(['subscriptions' => fn ($q) => $q->with(['freezes', 'plan'])
                ->where(fn ($w) => $w->where('end_date', '>=', $cutoff)->where('status', '!=', SubscriptionStatus::Cancelled->value)
                    ->orWhere(fn ($c) => $c->where('status', SubscriptionStatus::Cancelled->value)->where('end_date', '>=', Clock::today())))])
            ->orderBy('updated_at')->orderBy('id')
            ->paginate($data['per_page'] ?? 500);

        return ReceptionMemberResource::collection($members)->additional(['server_time' => now()->toIso8601String()]);
    }
}
