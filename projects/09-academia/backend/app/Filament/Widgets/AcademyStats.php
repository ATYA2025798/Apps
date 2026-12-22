<?php

namespace App\Filament\Widgets;

use App\Filament\Resources\Installments\InstallmentResource;
use App\Queries\DashboardStats;
use Filament\Widgets\Widget;

/** Three figures the office asks for every morning. Today's sessions have their own stage above. */
class AcademyStats extends Widget
{
    protected static ?int $sort = 3;

    protected string $view = 'filament.widgets.academy-stats';

    protected int|string|array $columnSpan = ['default' => 1, 'xl' => 4];

    public static function canView(): bool
    {
        return (bool) auth()->user()?->isOffice();
    }

    protected function getViewData(): array
    {
        $s = new DashboardStats;

        return [
            'students' => $s->activeStudents(),
            'groups' => $s->runningGroups(),
            'revenue' => number_format($s->monthRevenueIls() / 100),
            'overdue' => $s->overdue(),
            'installments' => InstallmentResource::getUrl('index', ['filters' => ['overdue' => ['isActive' => true], 'needs_reminder' => ['isActive' => false]]]),
        ];
    }
}
