<?php

namespace App\Queries;

use App\Models\SearchLog;
use Illuminate\Contracts\Database\Query\Expression;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/** Most-searched medicines that patients did NOT find (from search_logs), with the district they searched from. */
class UnmetDemand
{
    /** @return Collection<int, object{medicine_id:?int, query:?string, district:?string, misses:int, searches:int}> */
    public function top(int $days = 30, int $limit = 20): Collection
    {
        return SearchLog::query()
            ->where('created_at', '>=', now()->subDays($days))
            ->selectRaw('medicine_id, '.($this->queryExpr()).' as query, district, SUM(CASE WHEN found = 0 THEN 1 ELSE 0 END) as misses, COUNT(*) as searches')
            ->groupBy('medicine_id', 'district', $this->groupQuery())
            ->havingRaw('SUM(CASE WHEN found = 0 THEN 1 ELSE 0 END) > 0')
            ->orderByDesc('misses')->limit($limit)->get();
    }

    private function queryExpr(): string
    {
        return 'CASE WHEN medicine_id IS NULL THEN query ELSE NULL END';
    }

    private function groupQuery(): Expression
    {
        return DB::raw($this->queryExpr());
    }
}
