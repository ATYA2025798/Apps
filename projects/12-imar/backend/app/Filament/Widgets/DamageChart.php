<?php

namespace App\Filament\Widgets;

use App\Enums\DamageLevel;
use App\Queries\Stats;
use Filament\Widgets\ChartWidget;

class DamageChart extends ChartWidget
{
    protected static ?int $sort = 3;

    protected ?string $maxHeight = '280px';

    public function getHeading(): string
    {
        return __('admin.widgets.units_by_damage');
    }

    protected function getData(): array
    {
        $by = Stats::for(auth()->user())->unitsByDamage();

        return [
            'datasets' => [[
                'data' => array_values($by),
                'backgroundColor' => array_map(fn (DamageLevel $d) => $d->hex(), DamageLevel::cases()),
            ]],
            'labels' => array_map(fn (DamageLevel $d) => $d->label(), DamageLevel::cases()),
        ];
    }

    protected function getType(): string
    {
        return 'doughnut';
    }
}
