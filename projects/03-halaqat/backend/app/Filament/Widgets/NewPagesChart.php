<?php

namespace App\Filament\Widgets;

use App\Enums\RecitationType;
use App\Models\Recitation;
use App\Models\Student;
use Filament\Widgets\ChartWidget;

class NewPagesChart extends ChartWidget
{
    protected static ?int $sort = 3;

    protected ?string $maxHeight = '260px';

    protected int|string|array $columnSpan = ['md' => 1, 'xl' => 1];

    public function getHeading(): string
    {
        return __('admin.widgets.pages_chart');
    }

    protected function getData(): array
    {
        $today = today('Asia/Gaza');
        $from = $today->copy()->subDays(29);
        $rows = Recitation::query()
            ->whereIn('student_id', Student::query()->visibleTo(auth()->user())->select('id'))
            ->where('type', RecitationType::NewMemorization->value)
            ->whereBetween('recited_on', [$from->toDateString(), $today->toDateString()])
            ->selectRaw('recited_on as d, sum(pages_count) as p')->groupBy('recited_on')->pluck('p', 'd')
            ->mapWithKeys(fn ($p, $d) => [substr((string) $d, 0, 10) => (int) $p]);
        $labels = [];
        $data = [];
        for ($d = $from->copy(); $d->lte($today); $d->addDay()) {
            $labels[] = $d->format('m-d');
            $data[] = $rows[$d->toDateString()] ?? 0;
        }

        return [
            'datasets' => [[
                'label' => __('admin.fields.new_pages'), 'data' => $data,
                'backgroundColor' => '#14532D', 'borderRadius' => 3,
            ]],
            'labels' => $labels,
        ];
    }

    protected function getType(): string
    {
        return 'bar';
    }
}
