<?php

namespace App\Filament\Widgets;

use App\Enums\RecitationType;
use App\Models\Recitation;
use App\Models\Student;
use Filament\Support\RawJs;
use Filament\Widgets\ChartWidget;

class NewPagesChart extends ChartWidget
{
    protected static ?int $sort = 3;

    protected ?string $maxHeight = '300px';

    protected int|string|array $columnSpan = ['default' => 1, 'xl' => 7];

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
                'backgroundColor' => '#2B8A50', 'borderWidth' => 0, 'borderRadius' => 2, 'barPercentage' => 0.8,
            ]],
            'labels' => $labels,
        ];
    }

    protected function getOptions(): array|RawJs
    {
        // Single quotes only: Filament prints this inside a double-quoted attribute.
        return RawJs::make(<<<'JS'
        {
            locale: 'en',
            interaction: { mode: 'index', intersect: false },
            plugins: { legend: { display: false } },
            scales: {
                x: { grid: { display: false }, border: { display: false }, ticks: { maxRotation: 0, autoSkipPadding: 16, font: { family: 'IBM Plex Sans Arabic', size: 12 }, color: () => document.documentElement.classList.contains('dark') ? '#91a398' : '#5d6b63' } },
                y: { beginAtZero: true, border: { display: false }, grid: { color: () => document.documentElement.classList.contains('dark') ? '#1e2923' : '#ebeeec' }, ticks: { maxTicksLimit: 5, precision: 0, font: { family: 'IBM Plex Sans Arabic', size: 12 }, color: () => document.documentElement.classList.contains('dark') ? '#91a398' : '#5d6b63' } },
            },
        }
        JS);
    }

    protected function getType(): string
    {
        return 'bar';
    }
}
