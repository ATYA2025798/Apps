<?php

namespace App\Filament\Widgets;

use App\Models\Payment;
use App\Support\Period;
use Filament\Widgets\ChartWidget;

class PaymentsChart extends ChartWidget
{
    protected static ?int $sort = 4;

    protected int|string|array $columnSpan = 'full';

    protected ?string $maxHeight = '260px';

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
                'backgroundColor' => '#0F766E',
                'borderRadius' => 6,
            ]],
            'labels' => $months->map(fn ($m) => Period::arabicMonth($m))->all(),
        ];
    }

    protected function getType(): string
    {
        return 'bar';
    }
}
