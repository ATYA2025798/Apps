<?php

namespace App\Filament\Widgets;

use App\Filament\Resources\Groups\GroupResource;
use App\Queries\DashboardStats;
use Filament\Widgets\Widget;

/** Attendance of every running group against the minimum its own course asks for before it gives a certificate. */
class AttendanceByGroupChart extends Widget
{
    protected static ?int $sort = 2;

    protected string $view = 'filament.widgets.attendance-by-group';

    protected int|string|array $columnSpan = ['default' => 1, 'xl' => 8];

    public static function canView(): bool
    {
        return (bool) auth()->user()?->isOffice();
    }

    protected function getViewData(): array
    {
        return [
            'rows' => (new DashboardStats)->attendanceByGroup()->map(fn (array $r) => $r + ['url' => GroupResource::getUrl('view', ['record' => $r['id']])]),
        ];
    }
}
