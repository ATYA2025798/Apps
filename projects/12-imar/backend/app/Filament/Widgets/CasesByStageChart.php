<?php

namespace App\Filament\Widgets;

use App\Enums\CaseStage;
use App\Queries\Stats;
use Filament\Widgets\ChartWidget;

class CasesByStageChart extends ChartWidget
{
    protected static ?int $sort = 2;

    protected ?string $maxHeight = '280px';

    public function getHeading(): string
    {
        return __('admin.widgets.cases_by_stage');
    }

    protected function getData(): array
    {
        $by = Stats::for(auth()->user())->casesByStage();

        return [
            'datasets' => [[
                'label' => __('admin.resources.case.many'),
                'data' => array_values($by),
                'backgroundColor' => array_map(fn (CaseStage $s) => $s->hex(), CaseStage::cases()),
            ]],
            'labels' => array_map(fn (CaseStage $s) => $s->label(), CaseStage::cases()),
        ];
    }

    protected function getType(): string
    {
        return 'bar';
    }

    protected function getOptions(): array
    {
        return ['plugins' => ['legend' => ['display' => false]]];
    }
}
