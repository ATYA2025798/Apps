<?php

namespace App\Queries;

use App\Models\Batch;
use App\Models\Dispense;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/** Dashboard numbers, scoped: admin = whole network, owner = own pharmacy. Day boundaries in Asia/Gaza. */
class SalesSummary
{
    /** @return array{0: CarbonImmutable, 1: CarbonImmutable} UTC bounds of a local day */
    public static function dayBounds(?string $date = null): array
    {
        $tz = config('dawai.display_timezone');
        $start = CarbonImmutable::parse($date ?? now($tz)->toDateString(), $tz)->startOfDay();

        return [$start->utc(), $start->addDay()->utc()];
    }

    /** @return array{count:int, total_minor:int} */
    public function today(User $viewer): array
    {
        [$from, $to] = self::dayBounds();
        $row = Dispense::query()->visibleTo($viewer)->where('dispensed_at', '>=', $from)->where('dispensed_at', '<', $to)
            ->selectRaw('COUNT(*) as c, COALESCE(SUM(total_minor), 0) as t')->first();

        return ['count' => (int) $row->c, 'total_minor' => (int) $row->t];
    }

    /** Stock value at purchase price (unexpired, on hand). */
    public function stockValue(User $viewer): int
    {
        return (int) Batch::query()->visibleTo($viewer)->unexpired()->where('quantity', '>', 0)
            ->sum(DB::raw('quantity * purchase_price_minor'));
    }

    /** @return array<string, int> local date => total, last $days days */
    public function daily(User $viewer, int $days = 30): array
    {
        $tz = config('dawai.display_timezone');
        [$from] = self::dayBounds(now($tz)->subDays($days - 1)->toDateString());
        $out = [];
        for ($i = $days - 1; $i >= 0; $i--) {
            $out[now($tz)->subDays($i)->toDateString()] = 0;
        }
        Dispense::query()->visibleTo($viewer)->where('dispensed_at', '>=', $from)->get(['dispensed_at', 'total_minor'])
            ->each(function (Dispense $d) use (&$out, $tz) {
                $k = $d->dispensed_at->copy()->setTimezone($tz)->toDateString();
                if (isset($out[$k])) {
                    $out[$k] += $d->total_minor;
                }
            });

        return $out;
    }
}
