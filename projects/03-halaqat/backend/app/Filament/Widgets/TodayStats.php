<?php

namespace App\Filament\Widgets;

use App\Filament\Resources\Attendance\AttendanceResource;
use App\Filament\Resources\Recitations\RecitationResource;
use App\Queries\DashboardStats;
use Filament\Support\Icons\Heroicon;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class TodayStats extends StatsOverviewWidget
{
    protected static ?int $sort = 1;

    protected ?string $pollingInterval = '60s';

    protected int|array|null $columns = ['md' => 2, 'xl' => 4];

    protected function getStats(): array
    {
        $s = DashboardStats::for(auth()->user());
        $a = $s->attendanceToday();

        return [
            Stat::make(__('admin.widgets.attendance_today'), $a['rate'] !== null ? $a['rate'].'%' : '—')
                ->description(__('admin.widgets.attendance_today_desc', $a))
                ->icon(Heroicon::OutlinedCalendarDays)->color($a['rate'] === null ? 'gray' : ($a['rate'] >= 80 ? 'success' : 'warning'))
                ->url(AttendanceResource::getUrl('index')),
            Stat::make(__('admin.widgets.new_pages_month'), number_format($s->newPagesThisMonth()))->icon(Heroicon::OutlinedBookOpen)->color('primary'),
            Stat::make(__('admin.widgets.recitations_today'), number_format($s->recitationsToday()))->icon(Heroicon::OutlinedMicrophone)->color('info')
                ->url(RecitationResource::getUrl('index')),
            Stat::make(__('admin.widgets.active_students'), number_format($s->activeStudents()))->icon(Heroicon::OutlinedAcademicCap)->color('gray'),
        ];
    }
}
