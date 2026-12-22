<?php

namespace App\Queries;

use App\Enums\QuoteStatus;
use App\Enums\TicketStatus;
use App\Models\Invoice;
use App\Models\Part;
use App\Models\Quote;
use App\Models\Ticket;
use App\Models\TicketPart;
use App\Models\User;
use App\Support\Clock;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Numbers for the dashboard (spec §5) and the reports page. Revenue = money collected for invoices paid in the period
 * (deposit + amount paid at hand-over), by paid_at in shop time.
 */
final class ShopStats
{
    /** @return array<string, int> open tickets per status */
    public function inShopByStatus(): array
    {
        $rows = Ticket::query()->open()->selectRaw('status, count(*) as n')->groupBy('status')->pluck('n', 'status')->all();
        $out = [];
        foreach (TicketStatus::open() as $s) {
            $out[$s->value] = (int) ($rows[$s->value] ?? 0);
        }

        return $out;
    }

    public function overdueCount(): int
    {
        return Ticket::query()->open()->whereNotIn('status', TicketStatus::pickupValues())
            ->where('due_at', '<', now())->count();
    }

    /** Ready (or to be returned) devices not collected after N days. */
    public function readyUncollectedQuery(?int $days = null)
    {
        $days ??= (int) config('siyanati.ready_uncollected_days');

        $limit = now()->subDays($days);

        return Ticket::query()->where(fn (Builder $q) => $q
            ->where(fn (Builder $w) => $w->where('status', TicketStatus::Ready->value)->where('ready_at', '<', $limit))
            ->orWhere(fn (Builder $w) => $w->whereIn('status', [TicketStatus::RejectedByCustomer->value, TicketStatus::CannotRepair->value])
                ->whereDoesntHave('events', fn (Builder $e) => $e->where('created_at', '>=', $limit)->whereColumn('from_status', '!=', 'status'))));
    }

    public function waitingApprovalCount(): int
    {
        return Ticket::query()->where('status', TicketStatus::WaitingApproval->value)->count();
    }

    /** @return array{0: CarbonImmutable, 1: CarbonImmutable} UTC bounds of the current month in shop time */
    public static function monthBounds(?CarbonImmutable $at = null): array
    {
        $local = ($at ?? Clock::now())->setTimezone(Clock::TZ);

        return [$local->startOfMonth()->utc(), $local->startOfMonth()->addMonth()->utc()];
    }

    /** @return array{revenue: int, delivered: int} */
    public function month(?CarbonImmutable $at = null): array
    {
        [$from, $to] = self::monthBounds($at);

        return [
            'revenue' => $this->revenue($from, $to),
            'delivered' => Ticket::query()->whereBetween('delivered_at', [$from, $to])->count(),
        ];
    }

    public function revenue(CarbonImmutable $from, CarbonImmutable $to): int
    {
        return (int) Invoice::query()->paid()->where('paid_at', '>=', $from)->where('paid_at', '<', $to)
            ->sum(DB::raw('CASE WHEN deposit + amount_paid > total THEN total ELSE deposit + amount_paid END'));
    }

    /** @return array{labels: list<string>, revenue: list<float>, parts_profit: list<float>} last 6 months */
    public function revenueByMonth(int $months = 6): array
    {
        $out = ['labels' => [], 'revenue' => [], 'parts_profit' => []];
        $start = Clock::now()->startOfMonth()->subMonths($months - 1);
        for ($i = 0; $i < $months; $i++) {
            $m = $start->addMonths($i);
            [$from, $to] = self::monthBounds($m);
            $out['labels'][] = $m->format('Y-m');
            $out['revenue'][] = $this->revenue($from, $to) / 100;
            $out['parts_profit'][] = $this->partsProfit($from, $to) / 100;
        }

        return $out;
    }

    /** Sell − cost of parts used on tickets whose invoice was paid in the period. */
    public function partsProfit(CarbonImmutable $from, CarbonImmutable $to): int
    {
        return (int) TicketPart::query()
            ->join('invoices', 'invoices.ticket_id', '=', 'ticket_parts.ticket_id')
            ->whereNotNull('invoices.paid_at')->where('invoices.paid_at', '>=', $from)->where('invoices.paid_at', '<', $to)
            ->sum(DB::raw('ticket_parts.quantity * (ticket_parts.unit_price - ticket_parts.unit_cost)'));
    }

    /**
     * Per technician: open tickets now, repaired (delivered from ready) in the period, average hours received → ready.
     *
     * @return Collection<int, array{name: string, open: int, repaired: int, avg_hours: float|null}>
     */
    public function technicians(?CarbonImmutable $from = null, ?CarbonImmutable $to = null): Collection
    {
        [$mFrom, $mTo] = self::monthBounds();
        $from ??= $mFrom;
        $to ??= $mTo;

        return User::query()->technicians()->orderBy('name')->get()->map(function (User $u) use ($from, $to) {
            $repaired = Ticket::query()->where('technician_id', $u->id)->whereNotNull('ready_at')
                ->where('status', TicketStatus::Delivered->value)->whereBetween('delivered_at', [$from, $to])->get(['created_at', 'ready_at']);

            return [
                'name' => $u->name,
                'open' => Ticket::query()->where('technician_id', $u->id)->open()->count(),
                'repaired' => $repaired->count(),
                'avg_hours' => $repaired->isEmpty() ? null : round($repaired->avg(fn ($t) => $t->created_at->diffInMinutes($t->ready_at) / 60), 1),
            ];
        });
    }

    public function lowStockCount(): int
    {
        return Part::query()->lowStock()->count();
    }

    /** @return array<string, mixed> everything the reports page shows for a period (UTC bounds) */
    public function report(CarbonImmutable $from, CarbonImmutable $to): array
    {
        $paid = Invoice::query()->paid()->where('paid_at', '>=', $from)->where('paid_at', '<', $to);
        $parts = TicketPart::query()->join('invoices', 'invoices.ticket_id', '=', 'ticket_parts.ticket_id')
            ->whereNotNull('invoices.paid_at')->where('invoices.paid_at', '>=', $from)->where('invoices.paid_at', '<', $to);
        $partsSales = (int) (clone $parts)->sum(DB::raw('ticket_parts.quantity * ticket_parts.unit_price'));
        $partsCost = (int) (clone $parts)->sum(DB::raw('ticket_parts.quantity * ticket_parts.unit_cost'));
        $labor = (int) (clone $paid)->sum('labor');
        $discount = (int) (clone $paid)->sum('discount');

        $quotes = Quote::query()->whereBetween('decided_at', [$from, $to])->whereIn('decided_via', ['tracking_page', 'staff']);
        $decided = (clone $quotes)->count();
        $approved = (clone $quotes)->where('status', QuoteStatus::Approved->value)->count();

        $turn = Ticket::query()->whereNotNull('ready_at')->whereBetween('ready_at', [$from, $to])->get(['created_at', 'ready_at']);

        return [
            'received' => Ticket::query()->whereBetween('created_at', [$from, $to])->count(),
            'delivered' => Ticket::query()->whereBetween('delivered_at', [$from, $to])->count(),
            'revenue' => $this->revenue($from, $to),
            'labor' => $labor,
            'parts_sales' => $partsSales,
            'parts_cost' => $partsCost,
            'discount' => $discount,
            'gross_profit' => $labor + $partsSales - $partsCost - $discount,
            'approval_rate' => $decided ? round($approved * 100 / $decided) : null,
            'avg_turnaround' => $turn->isEmpty() ? null : round($turn->avg(fn ($t) => $t->created_at->diffInMinutes($t->ready_at) / 60), 1),
            'warranty_returns' => Ticket::query()->whereBetween('created_at', [$from, $to])->whereNotNull('warranty_claim_of')->count(),
            'top_brands' => Ticket::query()->whereBetween('tickets.created_at', [$from, $to])->join('devices', 'devices.id', '=', 'tickets.device_id')
                ->selectRaw('devices.brand as label, count(*) as n')->groupBy('devices.brand')->orderByDesc('n')->limit(8)->pluck('n', 'label')->all(),
            'top_parts' => (clone $parts)->join('parts', 'parts.id', '=', 'ticket_parts.part_id')
                ->selectRaw('parts.name as label, sum(ticket_parts.quantity) as n')->groupBy('parts.name')->orderByDesc('n')->limit(10)->pluck('n', 'label')->all(),
            'by_method' => (clone $paid)->selectRaw('payment_method as label, sum(CASE WHEN deposit + amount_paid > total THEN total ELSE deposit + amount_paid END) as n')
                ->groupBy('payment_method')->pluck('n', 'label')->all(),
            'technicians' => $this->technicians($from, $to),
        ];
    }
}
