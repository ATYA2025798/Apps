<?php

namespace App\Queries;

use App\Models\Batch;
use App\Models\User;
use App\Support\Clock;
use Illuminate\Support\Facades\DB;

/** The next thirteen weeks, day by day: which days have stock expiring on them, and what that stock cost. */
class ExpiryCalendar
{
    public const int DAYS = 91;

    /** @return array{days: list<array{n:int, cost:int}>, weeks: list<array{id:int, from:string, to:string, n:int, cost:int}>, soon: array{n:int, cost:int}, expired: int} */
    public function for(User $viewer): array
    {
        $byDate = Batch::query()->visibleTo($viewer)->where('quantity', '>', 0)
            ->whereDate('expiry_date', '<', Clock::today()->addDays(self::DAYS)->toDateString())
            ->groupBy('expiry_date')->toBase()
            ->get(['expiry_date', DB::raw('COUNT(*) as n'), DB::raw('SUM(quantity * purchase_price_minor) as cost')])
            ->keyBy(fn ($r) => substr((string) $r->expiry_date, 0, 10));

        $days = array_map(function (int $i) use ($byDate) {
            $row = $byDate->get(Clock::today()->addDays($i)->toDateString());

            return ['n' => (int) ($row->n ?? 0), 'cost' => (int) ($row->cost ?? 0)];
        }, range(0, self::DAYS - 1));

        $sum = fn (array $part) => ['n' => array_sum(array_column($part, 'n')), 'cost' => array_sum(array_column($part, 'cost'))];
        $weeks = [];
        foreach (array_chunk($days, 7) as $w => $week) {
            $weeks[] = ['id' => $w, 'from' => Clock::today()->addDays($w * 7)->toDateString(), 'to' => Clock::today()->addDays($w * 7 + 6)->toDateString()] + $sum($week);
        }

        return [
            'days' => $days,
            'weeks' => $weeks,
            'soon' => $sum(array_slice($days, 0, 31)), // today and the 30 days after it, like ExpiryBand
            'expired' => (int) $byDate->filter(fn ($r, string $date) => $date < Clock::today()->toDateString())->sum('n'),
        ];
    }
}
