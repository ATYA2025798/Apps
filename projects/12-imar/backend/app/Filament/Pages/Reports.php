<?php

namespace App\Filament\Pages;

use App\Enums\CaseStage;
use App\Models\Area;
use App\Models\CaseFile;
use App\Models\Partner;
use App\Queries\Reports as ReportsQuery;
use BackedEnum;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;

/** Spec §5 "Reports": by area and by partner + de-identified CSV export (no ID numbers, no phones). */
class Reports extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedChartBar;

    protected static ?int $navigationSort = 2;

    protected string $view = 'filament.pages.reports';

    public ?string $areaId = null;

    public ?string $partnerId = null;

    public ?string $stage = null;

    public static function getNavigationGroup(): ?string
    {
        return __('admin.nav.reports');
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
        return auth()->user()?->can('viewAny', CaseFile::class) ?? false;
    }

    public function exportUrl(): string
    {
        return route('reports.export', array_filter(['area_id' => $this->areaId, 'partner_id' => $this->partnerId, 'stage' => $this->stage]));
    }

    protected function getViewData(): array
    {
        $q = new ReportsQuery(auth()->user());

        return [
            'byArea' => $q->byArea(),
            'byPartner' => $q->byPartner(),
            'areas' => Area::query()->visibleTo(auth()->user())->orderBy('code')->get(),
            'partners' => Partner::query()->visibleTo(auth()->user())->orderBy('name')->get(),
            'stages' => CaseStage::cases(),
        ];
    }
}
