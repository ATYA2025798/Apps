<?php

namespace App\Filament\Widgets;

use App\Queries\DashboardStats;
use Filament\Widgets\ChartWidget;

class AttendanceByGroupChart extends ChartWidget
{
    protected static ?int $sort = 2;

    protected ?string $maxHeight = '280px';

    public static function canView(): bool
    {
        return (bool) auth()->user()?->isOffice();
    }

    public function getHeading(): string
    {
        return __('admin.widgets.attendance_by_group');
    }

    protected function getData(): array
    {
        $rows = (new DashboardStats)->attendanceByGroup();

        return [
            'datasets' => [[
                'label' => __('admin.widgets.attendance'),
                'data' => $rows->pluck('pct')->all(),
                'backgroundColor' => $rows->map(fn ($r) => $r['pct'] >= 75 ? '#3730A3' : '#F59E0B')->all(),
            ]],
            'labels' => $rows->map(fn ($r) => $r['label'])->all(),
        ];
    }

    protected function getOptions(): array
    {
        return ['scales' => ['y' => ['min' => 0, 'max' => 100]], 'plugins' => ['legend' => ['display' => false]]];
    }

    protected function getType(): string
    {
        return 'bar';
    }
}
