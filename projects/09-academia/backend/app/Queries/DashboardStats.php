<?php

namespace App\Queries;

use App\Domain\Attendance\AttendanceRate;
use App\Enums\EnrollmentStatus;
use App\Enums\GroupStatus;
use App\Enums\SessionStatus;
use App\Models\Attendance;
use App\Models\Enrollment;
use App\Models\Group;
use App\Models\GroupSession;
use App\Models\Installment;
use App\Support\Clock;
use Illuminate\Support\Collection;

/** Numbers for the dashboard (spec §5). Money is converted to ILS with the rate stored on each payment. */
class DashboardStats
{
    public function activeStudents(): int
    {
        return Enrollment::query()->where('status', EnrollmentStatus::Active->value)
            ->whereHas('group', fn ($q) => $q->where('status', GroupStatus::Running->value))
            ->distinct()->count('student_id');
    }

    public function runningGroups(): int
    {
        return Group::query()->where('status', GroupStatus::Running->value)->count();
    }

    /** Revenue of the current month (Asia/Gaza) in ILS minor units. */
    public function monthRevenueIls(): int
    {
        $now = Clock::now();
        $from = $now->startOfMonth()->utc();
        $to = $now->endOfMonth()->utc();

        return (int) round(Installment::query()->whereBetween('paid_at', [$from, $to])
            ->get(['amount_minor', 'fx_rate_to_ils'])
            ->sum(fn ($i) => $i->amount_minor * ($i->fx_rate_to_ils ?: 1)));
    }

    /** @return array{count:int, amount_ils:int} */
    public function overdue(): array
    {
        $items = Installment::query()->overdue()->get(['amount_minor', 'currency']);

        return [
            'count' => $items->count(),
            'amount_ils' => (int) round($items->sum(fn ($i) => $i->amount_minor * (float) config('academia.fx_to_ils.'.$i->currency->value, 1))),
        ];
    }

    /** @return array{total:int, open:int} */
    public function todaySessions(): array
    {
        $q = GroupSession::query()->whereDate('date', Clock::today())->where('status', '!=', SessionStatus::Cancelled->value);

        return ['total' => (clone $q)->count(), 'open' => (clone $q)->where('status', SessionStatus::Open->value)->count()];
    }

    /** Attendance % per running group (held sessions only). @return Collection<int, array{id:int, label:string, title:string, pct:float, min:int, held:int, all:int}> */
    public function attendanceByGroup(): Collection
    {
        return Group::query()->where('status', GroupStatus::Running->value)->with('course')->orderBy('code')->get()->map(function (Group $g) {
            $held = $g->sessions()->where('status', SessionStatus::Closed->value)->pluck('id');
            $possible = Attendance::query()->whereIn('group_session_id', $held)->count();
            $attended = Attendance::query()->whereIn('group_session_id', $held)->whereIn('status', ['present', 'late'])->count();

            return [
                'id' => $g->id, 'label' => $g->code, 'title' => $g->course->title, 'pct' => AttendanceRate::percent($attended, $possible),
                'min' => (int) $g->course->min_attendance_pct, 'held' => $held->count(), 'all' => $g->sessions()->where('status', '!=', SessionStatus::Cancelled->value)->count(),
            ];
        });
    }
}
