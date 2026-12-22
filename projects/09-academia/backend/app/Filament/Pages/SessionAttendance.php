<?php

namespace App\Filament\Pages;

use App\Actions\Attendance\MarkAttendance;
use App\Enums\AttendanceStatus;
use App\Exceptions\BusinessRuleException;
use App\Models\GroupSession;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Livewire\Attributes\Url;

/** Roster of one session with manual attendance buttons (present / late / absent / excused). */
class SessionAttendance extends Page
{
    protected static bool $shouldRegisterNavigation = false;

    protected string $view = 'filament.pages.session-attendance';

    #[Url]
    public ?int $session = null;

    public function getTitle(): string
    {
        return $this->record()->group->course->title;
    }

    public function getSubheading(): string
    {
        $s = $this->record();

        return __('admin.live.roster_of', ['code' => $s->group->code, 'date' => $s->date->format('j/n/Y')]);
    }

    public static function canAccess(): bool
    {
        return (bool) auth()->user()?->hasAnyRole(['admin', 'registrar', 'trainer']);
    }

    public function record(): GroupSession
    {
        $s = GroupSession::with('group.course')->findOrFail($this->session);
        abort_unless(auth()->user()->can('view', $s), 403);

        return $s;
    }

    public function mark(int $studentId, string $status): void
    {
        $s = $this->record();
        abort_unless(auth()->user()->can('run', $s), 403);
        $st = AttendanceStatus::tryFrom($status);
        abort_if($st === null, 422);
        try {
            app(MarkAttendance::class)->handle($s, $studentId, $st, auth()->user());
        } catch (BusinessRuleException $e) {
            Notification::make()->danger()->title($e->getMessage())->send();
        }
    }

    protected function getViewData(): array
    {
        $s = $this->record();
        $records = $s->attendances()->get()->keyBy('student_id');

        return [
            's' => $s,
            'canRun' => auth()->user()->can('run', $s),
            'statuses' => AttendanceStatus::cases(),
            'rows' => $s->group->attendingEnrollments()->with('student')->get()->sortBy('student.name')->map(fn ($e) => [
                'id' => $e->student_id, 'name' => $e->student->name, 'record' => $records[$e->student_id] ?? null,
            ]),
        ];
    }
}
