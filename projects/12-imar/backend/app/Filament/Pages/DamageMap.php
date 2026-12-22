<?php

namespace App\Filament\Pages;

use App\Enums\AssessmentStatus;
use App\Enums\CaseStage;
use App\Enums\DamageLevel;
use App\Filament\Resources\Buildings\BuildingResource;
use App\Models\Area;
use App\Models\Building;
use BackedEnum;
use Filament\Pages\Page;
use Filament\Support\Enums\Width;
use Filament\Support\Icons\Heroicon;
use Livewire\Attributes\Renderless;

/**
 * Spec §5 "Map": one point per building, coloured by the worst damage among its units, filterable by area and
 * case stage. Leaflet + OpenStreetMap tiles (served locally: leaflet assets in public/vendor).
 */
class DamageMap extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedMapPin;

    protected static ?int $navigationSort = 1;

    protected string $view = 'filament.pages.damage-map';

    protected Width|string|null $maxContentWidth = Width::Full;

    public ?string $areaId = null;

    public ?string $stage = null;

    public static function getNavigationGroup(): ?string
    {
        return __('admin.nav.reports');
    }

    public static function getNavigationLabel(): string
    {
        return __('admin.map.title');
    }

    public function getTitle(): string
    {
        return __('admin.map.title');
    }

    public static function canAccess(): bool
    {
        return auth()->user()?->can('viewAny', Building::class) ?? false;
    }

    public function updated(): void
    {
        $this->dispatch('imar-map-points', points: $this->points());
    }

    /** @return array{buildings: list<array<string, mixed>>, areas: list<array<string, mixed>>} */
    #[Renderless]
    public function points(): array
    {
        $user = auth()->user();
        $order = array_flip(array_map(fn (DamageLevel $d) => $d->value, DamageLevel::cases()));
        $buildings = Building::query()->visibleTo($user)
            ->when($this->areaId, fn ($q) => $q->where('area_id', $this->areaId))
            ->when($this->stage, fn ($q) => $q->whereHas('units.case', fn ($c) => $c->where('stage', $this->stage)))
            ->with(['units' => fn ($u) => $u->visibleTo($user)->with(['latestAssessment:id,housing_unit_id,damage_level,status,habitable,occupied', 'case:id,housing_unit_id,stage'])])
            ->limit(3000)->get();

        $points = [];
        foreach ($buildings as $b) {
            $levels = $b->units->map(fn ($u) => $u->latestAssessment)->filter(fn ($a) => $a && $a->status !== AssessmentStatus::Rejected)
                ->map(fn ($a) => $a->damage_level->value)->all();
            usort($levels, fn ($x, $y) => $order[$x] <=> $order[$y]);
            $worst = $levels ? DamageLevel::from($levels[0]) : null;
            $points[] = [
                'id' => $b->id,
                'lat' => $b->lat,
                'lng' => $b->lng,
                'code' => $b->code,
                'units' => $b->units->count(),
                'color' => $worst?->hex() ?? '#78716C',
                'damage' => $worst?->label() ?? __('admin.map.no_damage'),
                'unsafe' => $b->units->contains(fn ($u) => $u->latestAssessment && ! $u->latestAssessment->habitable && $u->latestAssessment->occupied),
                'url' => BuildingResource::getUrl('view', ['record' => $b->id]),
            ];
        }
        $areas = Area::query()->visibleTo($user)->when($this->areaId, fn ($q) => $q->whereKey($this->areaId))->get()
            ->map(fn (Area $a) => ['name' => $a->name, 'polygon' => $a->polygon, 'lat' => $a->center_lat, 'lng' => $a->center_lng])->values()->all();

        return ['buildings' => $points, 'areas' => $areas];
    }

    protected function getViewData(): array
    {
        return [
            'areas' => Area::query()->visibleTo(auth()->user())->orderBy('code')->get(),
            'stages' => CaseStage::cases(),
            'legend' => DamageLevel::cases(),
        ];
    }
}
