<?php

namespace App\Queries;

use App\Enums\AttendanceStatus;
use App\Models\Attendance;
use App\Models\Circle;
use App\Models\Recitation;
use App\Models\Student;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;

/** Numbers for the dashboard widgets, scoped to what the user may see. */
class DashboardStats
{
    public function __construct(private User $user, private ?int $circleId = null) {}

    public static function for(User $user, ?int $circleId = null): self
    {
        return new self($user, $circleId);
    }

    /** @return Builder<Student> */
    private function students(): Builder
    {
        return Student::query()->visibleTo($this->user)->where('is_active', true)
            ->when($this->circleId, fn (Builder $q) => $q->where('circle_id', $this->circleId));
    }

    /** @return array{present:int, late:int, absent:int, excused:int, unmarked:int, total:int, rate:int|null} */
    public function attendanceToday(?Carbon $today = null): array
    {
        $today ??= today('Asia/Gaza');
        $ids = $this->students()->pluck('id');
        $counts = Attendance::query()->whereIn('student_id', $ids)->whereDate('date', $today->toDateString())
            ->selectRaw('status, count(*) as c')->groupBy('status')->pluck('c', 'status');
        $present = (int) ($counts[AttendanceStatus::Present->value] ?? 0);
        $late = (int) ($counts[AttendanceStatus::Late->value] ?? 0);
        $absent = (int) ($counts[AttendanceStatus::Absent->value] ?? 0);
        $excused = (int) ($counts[AttendanceStatus::Excused->value] ?? 0);
        $marked = $present + $late + $absent + $excused;

        return [
            'present' => $present, 'late' => $late, 'absent' => $absent, 'excused' => $excused,
            'unmarked' => max(0, $ids->count() - $marked), 'total' => $ids->count(),
            'rate' => $marked ? (int) round(($present + $late) * 100 / $marked) : null,
        ];
    }

    /** New pages memorized (type "new") this calendar month. */
    public function newPagesThisMonth(?Carbon $today = null): int
    {
        $today ??= today('Asia/Gaza');

        return NewPages::total(Recitation::query()
            ->whereIn('student_id', $this->students()->select('id'))
            ->whereBetween('recited_on', [$today->copy()->startOfMonth()->toDateString(), $today->toDateString()]));
    }

    public function recitationsToday(?Carbon $today = null): int
    {
        $today ??= today('Asia/Gaza');

        return Recitation::query()->whereIn('student_id', $this->students()->select('id'))
            ->whereDate('recited_on', $today->toDateString())->count();
    }

    public function activeStudents(): int
    {
        return $this->students()->count();
    }

    /**
     * Circle comparison over the last $days days: new pages, average grade, attendance rate.
     *
     * @return list<array{circle:string, teacher:string|null, students:int, new_pages:int, avg_grade:float|null, attendance_rate:int|null}>
     */
    public function circleComparison(int $days = 30, ?Carbon $today = null): array
    {
        $today ??= today('Asia/Gaza');
        $from = $today->copy()->subDays($days - 1)->toDateString();

        return Circle::query()->visibleTo($this->user)->where('is_active', true)->with('teacher')->withCount(['students' => fn ($q) => $q->where('is_active', true)])
            ->orderBy('name')->get()
            ->map(function (Circle $c) use ($from, $today) {
                $rec = Recitation::query()->whereHas('student', fn ($q) => $q->where('circle_id', $c->id))
                    ->whereBetween('recited_on', [$from, $today->toDateString()]);
                $newPages = NewPages::total($rec);
                $avg = (clone $rec)->avg('grade');
                $att = Attendance::query()->where('circle_id', $c->id)->whereBetween('date', [$from, $today->toDateString()])
                    ->selectRaw('status, count(*) as c')->groupBy('status')->pluck('c', 'status');
                $total = (int) $att->sum();
                $presentish = (int) ($att[AttendanceStatus::Present->value] ?? 0) + (int) ($att[AttendanceStatus::Late->value] ?? 0);

                return [
                    'circle' => $c->name,
                    'teacher' => $c->teacher?->name,
                    'students' => (int) $c->students_count,
                    'new_pages' => $newPages,
                    'avg_grade' => $avg !== null ? round((float) $avg, 1) : null,
                    'attendance_rate' => $total ? (int) round($presentish * 100 / $total) : null,
                ];
            })->all();
    }

    /** @return list<array{student_id:int, name:string, circle:string|null, new_pages:int}> */
    public function topStudents(int $limit = 10, int $days = 30, ?Carbon $today = null): array
    {
        $today ??= today('Asia/Gaza');

        $pages = NewPages::perStudent(Recitation::query()
            ->whereIn('student_id', $this->students()->select('id'))
            ->whereBetween('recited_on', [$today->copy()->subDays($days - 1)->toDateString(), $today->toDateString()]));
        arsort($pages);

        return collect(array_slice($pages, 0, $limit, true))
            ->map(function (int $count, int $studentId) {
                $s = Student::query()->with('circle')->find($studentId);

                return ['student_id' => $studentId, 'name' => $s?->name ?? '-', 'circle' => $s?->circle?->name, 'new_pages' => $count];
            })->values()->all();
    }
}
