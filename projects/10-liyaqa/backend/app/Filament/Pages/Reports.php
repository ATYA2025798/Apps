<?php

namespace App\Filament\Pages;

use App\Queries\GymStats;
use BackedEnum;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;

/** Spec §5 "Reports": revenue by plan and month, renewal rate, peak hours. */
class Reports extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedChartBar;

    protected static ?int $navigationSort = 1;

    protected string $view = 'filament.pages.reports';

    public int $months = 6;

    public static function canAccess(): bool
    {
        return (bool) auth()->user()?->isAdmin();
    }

    public static function getNavigationGroup(): ?string
    {
        return __('admin.nav.reports');
    }

    public static function getNavigationLabel(): string
    {
        return __('admin.reports_page');
    }

    public function getTitle(): string
    {
        return __('admin.reports_page');
    }

    protected function getViewData(): array
    {
        $months = max(1, min(12, $this->months));

        return [
            'revenue' => GymStats::revenueByPlan($months),
            'renewal' => GymStats::renewalRate($months),
            'peak' => GymStats::peakHours(30),
        ];
    }
}
