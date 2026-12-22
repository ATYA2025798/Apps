<?php

namespace App\Queries;

use App\Enums\DriverSettlementStatus;
use App\Enums\OrderStatus;
use App\Models\DriverSettlement;
use App\Models\Order;
use App\Models\User;
use App\Support\Clock;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;

/** Numbers for the dashboard widgets and reports (spec §5). Scoped to the merchant for portal users. */
final class DashboardStats
{
    public function __construct(private ?User $user = null) {}

    public static function for(?User $user): self
    {
        return new self($user);
    }

    /** @return Builder<Order> */
    private function orders(): Builder
    {
        $q = Order::query();

        return $this->user ? $q->visibleTo($this->user) : $q;
    }

    /** Today's orders (created today, or still open from before) by status. @return array<string, int> */
    public function todayByStatus(): array
    {
        $start = Clock::at(Clock::today(), '00:00');
        $rows = $this->orders()->where(fn (Builder $q) => $q->where('created_at', '>=', $start)
            ->orWhereIn('status', [OrderStatus::New, OrderStatus::Assigned, OrderStatus::PickedUp, OrderStatus::OnTheWay]))
            ->selectRaw('status, count(*) as c')->groupBy('status')->pluck('c', 'status')->all();
        $out = [];
        foreach (OrderStatus::cases() as $s) {
            $out[$s->value] = (int) ($rows[$s->value] ?? 0);
        }

        return $out;
    }

    /** Success rate over a period: delivered / (delivered + failed attempts + returned). */
    public function successRate(int $days = 30): ?float
    {
        $since = CarbonImmutable::now()->subDays($days);
        $delivered = $this->orders()->where('status', OrderStatus::Delivered)->where('delivered_at', '>=', $since)->count();
        $failedAttempts = (int) $this->orders()->where('updated_at', '>=', $since)->sum('attempts');
        $total = $delivered + $failedAttempts;

        return $total ? round($delivered * 100 / $total, 1) : null;
    }

    public function createdToday(): int
    {
        return $this->orders()->where('created_at', '>=', Clock::at(Clock::today(), '00:00'))->count();
    }

    public function returnedToday(): int
    {
        return $this->orders()->where('status', OrderStatus::Returned)->where('returned_at', '>=', Clock::at(Clock::today(), '00:00'))->count();
    }

    /** Average minutes from assignment to delivery over a period. */
    public function avgDeliveryMinutes(int $days = 7): ?int
    {
        $rows = $this->orders()->where('status', OrderStatus::Delivered)->where('delivered_at', '>=', CarbonImmutable::now()->subDays($days))
            ->whereNotNull('assigned_at')->get(['assigned_at', 'delivered_at']);
        if ($rows->isEmpty()) {
            return null;
        }

        return (int) round($rows->avg(fn (Order $o) => $o->assigned_at->diffInMinutes($o->delivered_at, true)));
    }

    /** Cash currently with drivers (open settlements: to hand over). */
    public function cashWithDrivers(): array
    {
        $open = DriverSettlement::query()->where('status', DriverSettlementStatus::Open);

        return ['amount' => (int) $open->sum('expected_handover'), 'drivers' => (clone $open)->where('orders_count', '>', 0)->count()];
    }

    /** @return array{labels: list<string>, delivered: list<int>, failed: list<int>} last N days by business date */
    public function daily(int $days = 30): array
    {
        $labels = $delivered = $failed = [];
        $start = CarbonImmutable::parse(Clock::today(), Clock::TZ)->subDays($days - 1);
        $d = $this->orders()->where('delivered_at', '>=', $start->utc())->get(['delivered_at'])
            ->countBy(fn (Order $o) => $o->delivered_at->setTimezone(Clock::TZ)->toDateString());
        $r = $this->orders()->whereIn('status', [OrderStatus::Returned, OrderStatus::Failed])->where('updated_at', '>=', $start->utc())->get(['updated_at'])
            ->countBy(fn (Order $o) => $o->updated_at->setTimezone(Clock::TZ)->toDateString());
        for ($i = 0; $i < $days; $i++) {
            $day = $start->addDays($i)->toDateString();
            $labels[] = substr($day, 5);
            $delivered[] = (int) ($d[$day] ?? 0);
            $failed[] = (int) ($r[$day] ?? 0);
        }

        return compact('labels', 'delivered', 'failed');
    }
}
