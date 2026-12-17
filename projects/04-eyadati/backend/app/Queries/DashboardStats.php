<?php

namespace App\Queries;

use App\Enums\AppointmentStatus;
use App\Enums\TicketKind;
use App\Enums\TicketStatus;
use App\Models\Appointment;
use App\Models\QueueTicket;
use App\Models\User;
use App\Support\Clock;
use Carbon\CarbonImmutable;

/** Spec §5 dashboard numbers: patients today, average wait, no-show rate, peak hours. Scoped to what the user may see. */
final class DashboardStats
{
    public function __construct(private User $user) {}

    public static function for(User $user): self
    {
        return new self($user);
    }

    /** @return array{total: int, done: int, waiting: int} */
    public function patientsToday(): array
    {
        $q = QueueTicket::query()->visibleTo($this->user)->where('date', Clock::today());

        return [
            'total' => (clone $q)->count(),
            'done' => (clone $q)->where('status', TicketStatus::Done)->count(),
            'waiting' => (clone $q)->where('status', TicketStatus::Waiting)->count(),
        ];
    }

    /** Average minutes from arrival to being called, for tickets called today. */
    public function avgWaitToday(): ?int
    {
        $rows = QueueTicket::query()->visibleTo($this->user)->where('date', Clock::today())->whereNotNull('called_at')
            ->get(['checked_in_at', 'called_at']);
        if ($rows->isEmpty()) {
            return null;
        }

        return (int) round($rows->avg(fn (QueueTicket $t) => max(0, $t->checked_in_at->diffInSeconds($t->called_at)) / 60));
    }

    /** @return array{rate: ?float, no_show: int, total: int} over the last 30 days (excluding today and cancellations) */
    public function noShowRate(): array
    {
        $today = Clock::now();
        $q = Appointment::query()->visibleTo($this->user)
            ->whereBetween('date', [$today->subDays(30)->toDateString(), $today->subDay()->toDateString()])
            ->whereIn('status', [AppointmentStatus::Done, AppointmentStatus::NoShow]);
        $total = (clone $q)->count();
        $noShow = (clone $q)->where('status', AppointmentStatus::NoShow)->count();

        return ['rate' => $total ? round($noShow * 100 / $total, 1) : null, 'no_show' => $noShow, 'total' => $total];
    }

    /** @return array{total: int, pending: int} */
    public function appointmentsToday(): array
    {
        $q = Appointment::query()->visibleTo($this->user)->where('date', Clock::today())->where('status', '!=', AppointmentStatus::Cancelled);

        return ['total' => (clone $q)->count(), 'pending' => (clone $q)->where('status', AppointmentStatus::Booked)->count()];
    }

    /** Arrivals per local hour over the last 30 days. @return array<int, int> hour => count */
    public function peakHours(): array
    {
        $from = Clock::now()->subDays(30)->toDateString();
        $out = array_fill(7, 15, 0); // 07..21
        QueueTicket::query()->visibleTo($this->user)->where('date', '>=', $from)->pluck('checked_in_at')
            ->each(function ($at) use (&$out) {
                $h = (int) CarbonImmutable::parse($at)->setTimezone(Clock::TZ)->format('G');
                $out[$h] = ($out[$h] ?? 0) + 1;
            });
        ksort($out);

        return $out;
    }

    /** @return array{labels: list<string>, appointments: list<int>, walk_ins: list<int>} */
    public function dailyVisits(): array
    {
        $today = Clock::now()->startOfDay();
        $from = $today->subDays(29);
        $rows = QueueTicket::query()->visibleTo($this->user)->where('date', '>=', $from->toDateString())
            ->where('status', TicketStatus::Done)
            ->selectRaw('date, kind, count(*) as c')->groupBy('date', 'kind')->get();
        $map = [];
        foreach ($rows as $r) {
            $map[substr((string) $r->getRawOriginal('date'), 0, 10)][$r->getRawOriginal('kind')] = (int) $r->c;
        }
        $labels = $a = $w = [];
        for ($d = $from; $d->lessThanOrEqualTo($today); $d = $d->addDay()) {
            $k = $d->toDateString();
            $labels[] = $d->format('m-d');
            $a[] = $map[$k][TicketKind::Appointment->value] ?? 0;
            $w[] = $map[$k][TicketKind::WalkIn->value] ?? 0;
        }

        return ['labels' => $labels, 'appointments' => $a, 'walk_ins' => $w];
    }
}
