<?php

namespace App\Filament\Widgets;

use App\Filament\Resources\Attendance\AttendanceResource;
use App\Filament\Resources\Recitations\RecitationResource;
use App\Filament\Resources\Students\StudentResource;
use App\Models\Circle;
use App\Models\Student;
use App\Queries\DashboardStats;
use App\Queries\JuzShelf;
use Filament\Widgets\Widget;
use Illuminate\Support\Collection;

/** The thirty juz as volumes in their case, for all circles or one of them, with today's numbers under it. */
class MemorizedShelf extends Widget
{
    protected static ?int $sort = 1;

    protected static bool $isLazy = false;

    protected int|string|array $columnSpan = 'full';

    protected string $view = 'filament.widgets.memorized-shelf';

    /** 0 is every circle the user may see. */
    public int $circleId = 0;

    public function shift(int $by): void
    {
        $ids = $this->circles()->keys()->prepend(0)->values();
        $this->circleId = $ids->get((int) $ids->search($this->circleId) + ($by <=> 0), $this->circleId);
    }

    /** @return Collection<int, string> */
    private function circles(): Collection
    {
        return Circle::query()->visibleTo(auth()->user())->where('is_active', true)->orderBy('name')->pluck('name', 'id');
    }

    protected function getViewData(): array
    {
        $circles = $this->circles();
        $id = $circles->has($this->circleId) ? $this->circleId : 0;
        $shelf = app(JuzShelf::class)->for(Student::query()->visibleTo(auth()->user())->where('is_active', true)->when($id, fn ($q) => $q->where('circle_id', $id)));
        $stats = DashboardStats::for(auth()->user(), $id ?: null);

        return [
            'shelf' => $shelf,
            'scene' => JuzShelf::scene($shelf['juz']),
            'name' => $circles->get($id, __('admin.stage.all')),
            'hasPrevious' => $id !== 0,
            'hasNext' => $circles->isNotEmpty() && $circles->keys()->last() !== $id,
            'attendance' => $stats->attendanceToday(),
            'recitations' => $stats->recitationsToday(),
            'newPages' => $stats->newPagesThisMonth(),
            'urls' => [
                'students' => StudentResource::getUrl('index'),
                'attendance' => AttendanceResource::getUrl('index'),
                'recitations' => RecitationResource::getUrl('index'),
            ],
        ];
    }
}
