<?php

namespace App\Filament\Pages;

use App\Queries\Reports as ReportsQuery;
use App\Support\Clock;
use BackedEnum;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;

class Reports extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedChartBar;

    protected static ?int $navigationSort = 12;

    protected string $view = 'filament.pages.reports';

    public string $from = '';

    public string $to = '';

    public static function getNavigationGroup(): ?string
    {
        return __('admin.nav.finance');
    }

    public static function getNavigationLabel(): string
    {
        return __('admin.reports.title');
    }

    public function getTitle(): string
    {
        return __('admin.reports.title');
    }

    public static function canAccess(): bool
    {
        return auth()->user()?->isStaff() ?? false;
    }

    public function mount(): void
    {
        $this->to = Clock::today();
        $this->from = Clock::now()->subDays(29)->toDateString();
    }

    protected function getViewData(): array
    {
        $from = preg_match('/^\d{4}-\d{2}-\d{2}$/', $this->from) ? $this->from : Clock::today();
        $to = preg_match('/^\d{4}-\d{2}-\d{2}$/', $this->to) ? $this->to : Clock::today();
        if ($from > $to) {
            [$from, $to] = [$to, $from];
        }
        $r = new ReportsQuery($from, $to);

        return ['totals' => $r->totals(), 'drivers' => $r->byDriver(), 'merchants' => $r->byMerchant(), 'zones' => $r->byZone()];
    }
}
