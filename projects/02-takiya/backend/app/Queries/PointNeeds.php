<?php

namespace App\Queries;

use App\Models\Household;
use App\Support\PortionRules;

/** Portions the active families of each point are entitled to: shown while sharing out the pot, so no queue is longer than its meals by surprise. */
final class PointNeeds
{
    /** @return array<int, int> point_id => portions */
    public function portions(): array
    {
        $rules = PortionRules::current();

        return Household::query()->active()->selectRaw('default_point_id, members_count, count(*) as n')
            ->groupBy('default_point_id', 'members_count')->orderBy('default_point_id')->toBase()->get()
            ->groupBy('default_point_id')
            ->map(fn ($rows) => (int) $rows->sum(fn ($r) => $r->n * $rules->portionsFor((int) $r->members_count)))
            ->all();
    }
}
