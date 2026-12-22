<?php

namespace App\Filament\Pages;

use App\Models\Pharmacy;
use App\Queries\ExpiryReport;
use BackedEnum;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;

/** Value at risk: stock expiring within 30/90/180 days, valued in ₪ (purchase and sale price). */
class ExpiryReportPage extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedClock;

    protected static ?int $navigationSort = 1;

    protected string $view = 'filament.pages.expiry-report';

    public int $days = 90;

    public ?int $pharmacy = null;

    public static function canAccess(): bool
    {
        return (bool) auth()->user()?->can('view-reports');
    }

    public static function getNavigationGroup(): ?string
    {
        return __('admin.nav.reports');
    }

    public static function getNavigationLabel(): string
    {
        return __('admin.reports.expiry');
    }

    public function getTitle(): string
    {
        return __('admin.reports.expiry');
    }

    /** @return array<string, mixed> */
    public function getReport(): array
    {
        $this->days = in_array($this->days, [30, 90, 180], true) ? $this->days : 90;
        $user = auth()->user();
        $pharmacy = $user->isAdmin() ? $this->pharmacy : null;
        $r = app(ExpiryReport::class);

        return [
            'summary' => $r->summary($user, $this->days, $pharmacy),
            'rows' => $r->rows($user, $this->days, $pharmacy)->take(300),
            'pharmacies' => $user->isAdmin() ? Pharmacy::query()->orderBy('name')->pluck('name', 'id')->all() : [],
        ];
    }
}
