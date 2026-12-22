<?php

namespace App\Filament\Widgets;

use App\Filament\Resources\Batches\CookingBatchResource;
use App\Queries\ServingDay;
use Filament\Widgets\Widget;
use Illuminate\Support\Carbon;

/** The day's pot and the tables of its distribution points (3D scene + the same numbers as text). */
class ServingLine extends Widget
{
    protected static ?int $sort = 1;

    protected static bool $isLazy = false;

    protected int|string|array $columnSpan = 'full';

    protected string $view = 'filament.widgets.serving-line';

    /** Empty means "the latest cooking day", so an open screen moves on by itself when a new day starts. */
    public string $day = '';

    public function shift(int $by): void
    {
        $days = app(ServingDay::class)->days();
        $at = $days->search($this->day ?: $days->last());
        $to = $at === false ? null : $days->get($at + ($by <=> 0));
        if ($to !== null) {
            $this->day = $to === $days->last() ? '' : $to;
        }
    }

    protected function getViewData(): array
    {
        $days = app(ServingDay::class)->days();
        $day = $days->contains($this->day) ? $this->day : $days->last();
        $s = $day ? app(ServingDay::class)->get($day) : null;

        return [
            's' => $s,
            'title' => match (true) {
                $day === null => __('admin.stage.title'),
                $day === now('Asia/Gaza')->toDateString() => __('admin.stage.today'),
                default => Carbon::parse($day)->locale(app()->getLocale())->isoFormat('dddd'),
            },
            'date' => $day,
            'hasPrevious' => $day !== null && $day !== $days->first(),
            'hasNext' => $day !== null && $day !== $days->last(),
            'url' => $s && $s['batch'] ? CookingBatchResource::getUrl('view', ['record' => $s['batch']]) : CookingBatchResource::getUrl('index'),
            'scene' => [
                'level' => $s && $s['cooked'] ? round($s['left'] / $s['cooked'], 3) : 0,
                'hot' => $s !== null && $s['open'],
                'points' => array_map(fn ($p) => [$p['allocated'], $p['left']], $s['points'] ?? []),
            ],
        ];
    }
}
