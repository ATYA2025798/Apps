<?php

namespace App\Filament\Pages;

use App\Queries\ShopStats;
use App\Support\Clock;
use BackedEnum;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Livewire\Attributes\Url;

/** Owner reports for a chosen period: revenue, profit, approval rate, turnaround, brands, parts, technicians. */
class Reports extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedChartBar;

    protected static ?int $navigationSort = 4;

    protected string $view = 'filament.pages.reports';

    #[Url]
    public ?string $from = null;

    #[Url]
    public ?string $to = null;

    public static function getNavigationGroup(): ?string
    {
        return __('admin.nav.store');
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
        return (bool) auth()->user()?->isOwner();
    }

    public function mount(): void
    {
        $this->from ??= Clock::now()->startOfMonth()->toDateString();
        $this->to ??= Clock::today();
    }

    protected function getViewData(): array
    {
        $from = preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) $this->from) ? $this->from : Clock::now()->startOfMonth()->toDateString();
        $to = preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) $this->to) ? $this->to : Clock::today();

        return ['r' => app(ShopStats::class)->report(Clock::at($from, '00:00'), Clock::at($to, '00:00')->addDay())];
    }
}
