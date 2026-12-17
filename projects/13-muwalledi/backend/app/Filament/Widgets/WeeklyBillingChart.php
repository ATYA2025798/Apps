<?php

namespace App\Filament\Widgets;

use App\Models\BillingPeriod;
use Filament\Widgets\ChartWidget;

/** Billed vs collected per period (last 12). */
class WeeklyBillingChart extends ChartWidget
{
    protected static ?int $sort = 4;

    protected int|string|array $columnSpan = 'full';

    protected ?string $maxHeight = '260px';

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
                ['label' => __('admin.reports.revenue'), 'data' => $periods->map(fn ($p) => round(($p->bills_sum_amount_minor ?? 0) / 100))->all(),
                    'backgroundColor' => '#1E3A8A'],
                ['label' => __('admin.fields.paid'), 'data' => $periods->map(fn ($p) => round(($p->bills_sum_paid_minor ?? 0) / 100))->all(),
                    'backgroundColor' => '#FACC15'],
            ],
            'labels' => $periods->map(fn ($p) => $p->ends_on->format('m-d'))->all(),
        ];
    }

    protected function getType(): string
    {
        return 'bar';
    }
}
