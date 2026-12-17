<?php

namespace App\Queries;

use App\Enums\BookingStatus;
use App\Enums\CheckInResult;
use App\Enums\SubscriptionStatus;
use App\Models\Booking;
use App\Models\CheckIn;
use App\Models\ClassSession;
use App\Models\Payment;
use App\Models\Subscription;
use App\Support\Clock;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;

/**
 * Dashboard and report numbers (spec §5). Grouping by local hour/month is done in PHP so the same code
 * runs on MySQL and SQLite (tests) and respects Asia/Gaza.
 */
final class GymStats
{
    /** @return array{active: int, frozen: int, expiring: int} */
    public static function members(?string $today = null): array
    {
        $today ??= Clock::today();
        $running = Subscription::query()->where('start_date', '<=', $today)->where('end_date', '>=', $today);

        return [
            'active' => (clone $running)->where('status', SubscriptionStatus::Active->value)->distinct()->count('member_id'),
            'frozen' => (clone $running)->where('status', SubscriptionStatus::Frozen->value)->distinct()->count('member_id'),
            'expiring' => self::expiringSoon($today)->distinct()->count('member_id'),
        ];
    }

    /**
     * Active subscriptions ending within $days days whose member has no later subscription queued (spec §8:
     * "تنتهي خلال 7 أيام" must not list members who already renewed).
     *
     * @return Builder<Subscription>
     */
    public static function expiringSoon(?string $today = null, int $days = 7): Builder
    {
        $today ??= Clock::today();

        return Subscription::query()
            ->where('status', SubscriptionStatus::Active->value)
            ->whereBetween('end_date', [$today, Clock::addDays($today, $days)])
            ->whereHas('member', fn ($m) => $m->where('is_active', true))
            ->whereNotExists(fn ($q) => $q->selectRaw('1')->from('subscriptions as later')
                ->whereColumn('later.member_id', 'subscriptions.member_id')
                ->whereColumn('later.start_date', '>', 'subscriptions.end_date')
                ->where('later.status', '!=', SubscriptionStatus::Cancelled->value)
                ->whereNull('later.deleted_at'));
    }

    /** @return array{visits: int, allowed: int, denied: int} */
    public static function checkInsOn(?string $date = null): array
    {
        $q = CheckIn::query()->whereBetween('checked_at', Clock::dayRange($date ?? Clock::today()));

        return [
            'visits' => (clone $q)->where('counted', true)->count(),
            'allowed' => (clone $q)->where('result', CheckInResult::Allowed->value)->count(),
            'denied' => (clone $q)->where('result', CheckInResult::Denied->value)->count(),
        ];
    }

    /** Counted visits per local hour for one day. @return array<int, int> hour => visits */
    public static function checkInsByHour(?string $date = null): array
    {
        $hours = array_fill(0, 24, 0);
        CheckIn::query()->where('counted', true)->whereBetween('checked_at', Clock::dayRange($date ?? Clock::today()))
            ->pluck('checked_at')->each(function ($at) use (&$hours) {
                $hours[Clock::local($at)->hour]++;
            });

        return $hours;
    }

    /** @return array{ils_minor: int, count: int} */
    public static function revenueThisMonth(): array
    {
        $start = Clock::now()->startOfMonth();
        $q = Payment::query()->whereBetween('paid_at', [$start->utc(), $start->endOfMonth()->utc()]);

        return ['ils_minor' => (int) (clone $q)->sum('amount_ils_minor'), 'count' => (clone $q)->count()];
    }

    /** @return array{bookings: int, sessions: int} */
    public static function bookingsToday(): array
    {
        $range = Clock::dayRange(Clock::today());
        $sessions = ClassSession::query()->where('is_cancelled', false)->whereBetween('starts_at', $range);

        return [
            'bookings' => Booking::query()->where('status', '!=', BookingStatus::Cancelled->value)
                ->whereIn('class_session_id', (clone $sessions)->select('id'))->count(),
            'sessions' => $sessions->count(),
        ];
    }

    /** @return list<string> last $n local months as "Y-m", oldest first */
    public static function months(int $n = 6): array
    {
        $now = Clock::now()->startOfMonth();

        return array_map(fn ($i) => $now->subMonths($i)->format('Y-m'), range($n - 1, 0));
    }

    /**
     * Revenue (ILS agorot) by plan and local month.
     *
     * @return array{months: list<string>, rows: array<string, array<string, int>>, totals: array<string, int>}
     */
    public static function revenueByPlan(int $n = 6): array
    {
        $months = self::months($n);
        $from = CarbonImmutable::parse($months[0].'-01', Clock::TZ)->utc();
        $rows = [];
        $totals = array_fill_keys($months, 0);
        Payment::query()->with('subscription.plan')->where('paid_at', '>=', $from)->get()
            ->each(function (Payment $p) use (&$rows, &$totals) {
                $m = Clock::local($p->paid_at)->format('Y-m');
                if (! array_key_exists($m, $totals)) {
                    return;
                }
                $plan = $p->subscription?->plan?->name ?? '—';
                $rows[$plan] ??= array_fill_keys(array_keys($totals), 0);
                $rows[$plan][$m] += $p->amount_ils_minor;
                $totals[$m] += $p->amount_ils_minor;
            });
        ksort($rows);

        return ['months' => $months, 'rows' => $rows, 'totals' => $totals];
    }

    /**
     * Renewal rate per month: subscriptions that ended in the month and were followed by another
     * subscription of the same member starting within 14 days after the end.
     *
     * @return array<string, array{ended: int, renewed: int, rate: float|null}>
     */
    public static function renewalRate(int $n = 6): array
    {
        $months = self::months($n);
        $today = Clock::today();
        $out = array_fill_keys($months, ['ended' => 0, 'renewed' => 0, 'rate' => null]);
        $subs = Subscription::query()->where('status', '!=', SubscriptionStatus::Cancelled->value)
            ->where('end_date', '>=', $months[0].'-01')->where('end_date', '<', $today)
            ->get(['id', 'member_id', 'start_date', 'end_date']);
        $byMember = Subscription::query()->where('status', '!=', SubscriptionStatus::Cancelled->value)
            ->whereIn('member_id', $subs->pluck('member_id')->unique())->get(['id', 'member_id', 'start_date'])->groupBy('member_id');

        foreach ($subs as $s) {
            $m = substr($s->end_date, 0, 7);
            if (! isset($out[$m])) {
                continue;
            }
            $out[$m]['ended']++;
            $limit = Clock::addDays($s->end_date, 14);
            $renewed = ($byMember[$s->member_id] ?? collect())->contains(fn ($o) => $o->id !== $s->id && $o->start_date > $s->start_date && $o->start_date <= $limit);
            $out[$m]['renewed'] += $renewed ? 1 : 0;
        }
        foreach ($out as $m => $r) {
            $out[$m]['rate'] = $r['ended'] ? round($r['renewed'] * 100 / $r['ended'], 1) : null;
        }

        return $out;
    }

    /** Counted visits per local hour over the last $days days. @return array<int, array{visits: int, avg: float}> */
    public static function peakHours(int $days = 30): array
    {
        $hours = array_fill(0, 24, 0);
        CheckIn::query()->where('counted', true)->where('checked_at', '>=', now()->subDays($days))
            ->pluck('checked_at')->each(function ($at) use (&$hours) {
                $hours[Clock::local($at)->hour]++;
            });

        return array_map(fn ($v) => ['visits' => $v, 'avg' => round($v / $days, 1)], $hours);
    }
}
