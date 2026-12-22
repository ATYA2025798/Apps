<?php

namespace App\Queries;

use App\Enums\BloodType;
use App\Models\BloodRequest;
use App\Models\User;

/** The rail on the home page: for each blood group, what its open requests ask for and what has been given. */
final class BloodRail
{
    /** @return list<array{type: string, requests: int, critical: int, needed: int, received: int, missing: int}> */
    public static function for(User $user): array
    {
        $rows = BloodRequest::query()->visibleTo($user)->open()->toBase()
            ->selectRaw("blood_type, count(*) as requests, sum(case when urgency = 'critical' then 1 else 0 end) as critical, sum(units_needed) as needed, sum(units_received) as received")
            ->groupBy('blood_type')->get()->keyBy('blood_type');

        return array_map(function (string $type) use ($rows) {
            $r = $rows->get($type);
            $needed = (int) ($r->needed ?? 0);
            $received = min($needed, (int) ($r->received ?? 0));

            return [
                'type' => $type,
                'requests' => (int) ($r->requests ?? 0),
                'critical' => (int) ($r->critical ?? 0),
                'needed' => $needed,
                'received' => $received,
                'missing' => $needed - $received,
            ];
        }, BloodType::values());
    }
}
