<?php

namespace App\Filament\Widgets;

use App\Queries\DashboardStats;
use Filament\Widgets\Widget;

class TopStudents extends Widget
{
    protected static ?int $sort = 4;

    protected int|string|array $columnSpan = ['default' => 1, 'xl' => 5];

    protected string $view = 'filament.widgets.top-students';

    protected function getViewData(): array
    {
        return ['rows' => DashboardStats::for(auth()->user())->topStudents(6)];
    }
}
