<?php

namespace App\Filament\Pages;

use App\Domain\Grades\FinalGrade;
use App\Models\Grade;
use App\Models\Group;
use BackedEnum;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Url;

/** Spec §5 "Grades": students × assessments grid for one group, weighted final grade per student. */
class Gradebook extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedTableCells;

    protected static ?int $navigationSort = 4;

    protected string $view = 'filament.pages.gradebook';

    #[Url]
    public ?int $group = null;

    /** @var array<string, string|null> "assessmentId:studentId" => score */
    public array $scores = [];

    /** What was on screen when the page loaded: only cells changed here are saved, so a colleague's grades stay. @var array<string, string> */
    #[Locked]
    public array $loaded = [];

    public static function getNavigationGroup(): ?string
    {
        return __('admin.nav.teaching');
    }

    public static function getNavigationLabel(): string
    {
        return __('admin.gradebook.title');
    }

    public function getTitle(): string
    {
        return __('admin.gradebook.title');
    }

    public static function canAccess(): bool
    {
        return (bool) auth()->user()?->hasAnyRole(['admin', 'registrar', 'trainer']);
    }

    public function mount(): void
    {
        $this->loadScores();
    }

    public function updatedGroup(): void
    {
        $this->loadScores();
    }

    public function groupOptions(): array
    {
        $u = auth()->user();

        return Group::query()->when(! $u->isOffice(), fn ($query) => $query->taughtBy($u))->whereIn('status', ['running', 'finished'])
            ->with('course')->orderByDesc('start_date')->get()->mapWithKeys(fn ($g) => [$g->id => $g->label()])->all();
    }

    public function current(): ?Group
    {
        if (! $this->group) {
            return null;
        }
        $g = Group::with(['assessments', 'course'])->find($this->group);
        abort_unless($g && auth()->user()->can('view', $g), 403);

        return $g;
    }

    public function canEdit(?Group $g): bool
    {
        $u = auth()->user();

        return $g !== null && ($u->isAdmin() || ($u->isTrainer() && $u->trainer?->id === $g->trainer_id));
    }

    private function loadScores(): void
    {
        $this->scores = $this->loaded = [];
        $g = $this->current();
        if (! $g) {
            return;
        }
        foreach (Grade::query()->whereIn('assessment_id', $g->assessments->pluck('id'))->get() as $grade) {
            $this->scores[$grade->assessment_id.':'.$grade->student_id] = rtrim(rtrim(number_format($grade->score, 2, '.', ''), '0'), '.');
        }
        $this->loaded = $this->scores;
    }

    public function save(): void
    {
        $g = $this->current();
        abort_unless($this->canEdit($g), 403);
        $students = $g->attendingEnrollments()->with('student')->get()->pluck('student.name', 'student_id')->all();
        $changes = [];
        foreach ($g->assessments as $a) {
            foreach ($students as $sid => $name) {
                $value = trim((string) ($this->scores[$a->id.':'.$sid] ?? ''));
                if ($value === (string) ($this->loaded[$a->id.':'.$sid] ?? '')) {
                    continue;
                }
                // A grade above the maximum is a typing mistake (85 → 855): ask, never guess a full mark.
                if ($value !== '' && (! is_numeric($value) || (float) $value < 0 || (float) $value > $a->max_score)) {
                    Notification::make()->danger()->title(__('admin.gradebook.bad_score', ['name' => $name, 'title' => $a->title, 'max' => $a->max_score]))->send();

                    return;
                }
                $changes[] = [$a->id, $sid, $value];
            }
        }
        DB::transaction(function () use ($changes) {
            foreach ($changes as [$assessment, $sid, $value]) {
                $value === ''
                    ? Grade::query()->where('assessment_id', $assessment)->where('student_id', $sid)->delete()
                    : Grade::query()->updateOrCreate(['assessment_id' => $assessment, 'student_id' => $sid], ['score' => (float) $value, 'graded_by' => auth()->id()]);
            }
        });
        $count = count($changes);
        $this->loadScores();
        Notification::make()->success()->title(__('admin.gradebook.saved', ['count' => $count]))->send();
    }

    protected function getViewData(): array
    {
        $g = $this->current();
        $rows = collect();
        if ($g) {
            $rows = $g->attendingEnrollments()->with('student')->get()->sortBy('student.name')->map(function ($e) use ($g) {
                $final = FinalGrade::percent($g->assessments->map(fn ($a) => [
                    'weight' => $a->weight, 'max' => $a->max_score,
                    'score' => ($v = $this->scores[$a->id.':'.$e->student_id] ?? null) === null || $v === '' ? null : (float) $v,
                ])->all());

                return ['id' => $e->student_id, 'name' => $e->student->name, 'final' => $final];
            });
        }

        return ['g' => $g, 'rows' => $rows, 'options' => $this->groupOptions(), 'editable' => $this->canEdit($g)];
    }
}
