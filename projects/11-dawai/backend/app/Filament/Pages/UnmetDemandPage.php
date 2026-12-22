<?php

namespace App\Filament\Pages;

use App\Filament\Support\Fmt;
use App\Models\Medicine;
use App\Queries\UnmetDemand;
use BackedEnum;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;

/** What patients search for and do not find (search_logs), by medicine/query and district. */
class UnmetDemandPage extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedMagnifyingGlassCircle;

    protected static ?int $navigationSort = 2;

    protected string $view = 'filament.pages.unmet-demand';

    public int $days = 30;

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
        return __('admin.reports.unmet');
    }

    public function getTitle(): string
    {
        return __('admin.reports.unmet');
    }

    /** @return list<array{name:string, ingredient:?string, district:?string, misses:int, searches:int}> */
    public function getRows(): array
    {
        $this->days = in_array($this->days, [7, 30, 90], true) ? $this->days : 30;
        $rows = app(UnmetDemand::class)->top($this->days, 50);
        $meds = Medicine::withTrashed()->with('activeIngredient')->whereIn('id', $rows->pluck('medicine_id')->filter())->get()->keyBy('id');

        return $rows->map(fn ($r) => [
            'name' => $r->medicine_id ? (Fmt::medicine($meds->get($r->medicine_id)) ?? '#'.$r->medicine_id) : '«'.$r->query.'»',
            'ingredient' => $r->medicine_id ? $meds->get($r->medicine_id)?->activeIngredient?->displayName() : null,
            'district' => $r->district,
            'misses' => (int) $r->misses,
            'searches' => (int) $r->searches,
        ])->all();
    }
}
