<?php

namespace App\Filament\Widgets;

use App\Models\Payment;
use App\Support\Period;
use Filament\Support\RawJs;
use Filament\Widgets\ChartWidget;

class PaymentsChart extends ChartWidget
{
    protected static ?int $sort = 4;

    protected int|string|array $columnSpan = ['default' => 'full', 'xl' => 8];

    protected ?string $maxHeight = '300px';

    public function getHeading(): string
    {
        return __('admin.widgets.payments_chart');
    }

    protected function getData(): array
    {
        $months = collect(range(5, 0))->map(fn ($i) => now('Asia/Gaza')->startOfMonth()->subMonths($i)->format('Y-m'));
        $sums = Payment::query()->whereIn('period_month', $months)->selectRaw('period_month, sum(amount_ils_minor) as total')
            ->groupBy('period_month')->pluck('total', 'period_month');

        return [
            'datasets' => [[
                'label' => 'ILS',
                'data' => $months->map(fn ($m) => round(((int) ($sums[$m] ?? 0)) / 100))->all(),
                // The running month stands out; the ones before it are context.
                'backgroundColor' => [...array_fill(0, 5, '#8DBDB7'), '#0F766E'],
                'borderWidth' => 0,
                'borderRadius' => 3,
                'maxBarThickness' => 56,
            ]],
            'labels' => $months->map(fn ($m) => Period::label($m))->all(),
        ];
    }

    protected function getOptions(): array|RawJs
    {
        // Single quotes only: Filament prints this inside a double-quoted attribute.
        return RawJs::make(<<<'JS'
        {
            locale: 'en',
            plugins: { legend: { display: false } },
            scales: {
                x: { grid: { display: false }, border: { display: false }, ticks: { font: { family: 'IBM Plex Sans Arabic', size: 12 }, color: () => document.documentElement.classList.contains('dark') ? '#8fa8a3' : '#576866' } },
                y: { border: { display: false }, grid: { color: () => document.documentElement.classList.contains('dark') ? '#192e2a' : '#eaf0ee' }, ticks: { maxTicksLimit: 5, callback: (v) => v.toLocaleString('en-US'), font: { family: 'IBM Plex Sans Arabic', size: 12 }, color: () => document.documentElement.classList.contains('dark') ? '#8fa8a3' : '#576866' } },
            },
        }
        JS);
    }

    protected function getType(): string
    {
        return 'bar';
    }
}
