<?php

namespace App\Queries;

use App\Enums\RecitationType;
use App\Models\Recitation;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\Relation;

/**
 * "New pages" = DISTINCT mushaf pages covered by new-memorization recitations, per student.
 * Summing pages_count over-counts: daily lessons that share a page (البقرة 142–146 → 22–23, 147–152 → 23,
 * 153–158 → 23–24) would count page 23 three times (5 instead of 3).
 */
class NewPages
{
    /**
     * @param  Builder<Recitation>|Relation<Recitation, *, *>  $query  recitations already filtered by student(s) and period
     * @return array<int, int> student_id => distinct new pages
     */
    public static function perStudent(Builder|Relation $query): array
    {
        $pages = [];
        (clone $query)->where('type', RecitationType::NewMemorization->value)
            ->toBase()->select(['student_id', 'from_page', 'to_page'])->orderBy('id')
            ->get()->each(function ($r) use (&$pages) {
                for ($p = (int) $r->from_page; $p <= (int) $r->to_page; $p++) {
                    $pages[(int) $r->student_id][$p] = true;
                }
            });

        return array_map('count', $pages);
    }

    /** @param  Builder<Recitation>|Relation<Recitation, *, *>  $query */
    public static function total(Builder|Relation $query): int
    {
        return array_sum(self::perStudent($query));
    }
}
