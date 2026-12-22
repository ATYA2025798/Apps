<?php

namespace App\Filament\Widgets;

use App\Models\BillingPeriod;
use Filament\Support\RawJs;
use Filament\Widgets\ChartWidget;

/** Billed vs collected per period (last 12). The collected bar fills the billed one, so the gap is what is still owed. */
class WeeklyBillingChart extends ChartWidget
{
    protected static ?int $sort = 3;

    protected int|string|array $columnSpan = ['default' => 'full', 'xl' => 8];

    protected ?string $maxHeight = '290px';

    public function getHeading(): string
    {
        return __('admin.widgets.billing_chart');
    }

    protected function getData(): array
    {
        $periods = BillingPeriod::query()->whereNotNull('issued_at')->latest('ends_on')->limit(12)
            ->withSum('bills', 'amount_minor')->withSum('bills', 'paid_minor')->get()->reverse()->values();

        return [
            'datasets' => [
                ['label' => __('admin.fields.paid'), 'data' => $periods->map(fn ($p) => round(($p->bills_sum_paid_minor ?? 0) / 100))->all(), 'borderWidth' => 0],
                ['label' => __('admin.reports.revenue'), 'data' => $periods->map(fn ($p) => round(($p->bills_sum_amount_minor ?? 0) / 100))->all(), 'borderWidth' => 0],
            ],
            'labels' => $periods->map(fn ($p) => $p->ends_on->format('d/m'))->all(),
        ];
    }

    /** Time runs with the reading direction of the page. Single quotes only: this lands inside a double-quoted HTML attribute. */
    protected function getOptions(): RawJs
    {
        $rtl = app()->getLocale() === 'ar' ? 'true' : 'false';
        $side = $rtl === 'true' ? 'right' : 'left';

        // [paid, billed], light then dark.
        $fill = fn (string $light, string $dark) => "(c) => (document.documentElement.classList.contains('dark') ? [{$dark}] : [{$light}])[c.datasetIndex]";
        $bar = $fill("'#2F55B5', '#B9C6E6'", "'#A4BFFF', '#5A6CA0'");
        $hover = $fill("'#1E3A8A', '#A5B5DD'", "'#C3D5FF', '#6D80B6'");

        return RawJs::make(<<<JS
            {
                locale: 'en',
                datasets: { bar: { backgroundColor: {$bar}, hoverBackgroundColor: {$hover} } },
                font: { family: 'IBM Plex Sans Arabic, sans-serif' },
                grouped: false, barPercentage: 0.62, categoryPercentage: 1, maxBarThickness: 44, borderRadius: 3,
                interaction: { mode: 'index', intersect: false },
                scales: {
                    x: { reverse: {$rtl}, grid: { display: false }, border: { display: false }, ticks: { color: () => document.documentElement.classList.contains('dark') ? '#A3AECB' : '#56617F', font: { family: 'IBM Plex Sans Arabic, sans-serif' } } },
                    y: { position: '{$side}', beginAtZero: true, border: { display: false }, ticks: { color: () => document.documentElement.classList.contains('dark') ? '#A3AECB' : '#56617F', font: { family: 'IBM Plex Sans Arabic, sans-serif' }, maxTicksLimit: 5, callback: (v) => v.toLocaleString('en-US') } },
                },
                plugins: {
                    legend: { align: 'start', rtl: {$rtl}, labels: { boxWidth: 10, boxHeight: 10, font: { family: 'IBM Plex Sans Arabic, sans-serif', size: 13 } } },
                    tooltip: { rtl: {$rtl}, callbacks: { label: (c) => ' ' + c.dataset.label + ': ' + c.parsed.y.toLocaleString('en-US') } },
                },
            }
            JS);
    }

    protected function getType(): string
    {
        return 'bar';
    }
}
