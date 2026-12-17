<?php

namespace App\Filament\Widgets;

use App\Queries\DashboardStats;
use Filament\Widgets\Widget;

class TopStudents extends Widget
{
    protected static ?int $sort = 4;

    protected int|string|array $columnSpan = ['md' => 1, 'xl' => 1];

    protected string $view = 'filament.widgets.top-students';

    protected function getViewData(): array
    {
        return ['rows' => DashboardStats::for(auth()->user())->topStudents(8)];
    }
}
