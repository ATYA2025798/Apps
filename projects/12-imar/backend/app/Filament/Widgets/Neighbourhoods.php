<?php

namespace App\Filament\Widgets;

use App\Filament\Resources\HousingUnits\HousingUnitResource;
use App\Queries\AreaModel;
use Filament\Widgets\Widget;

/** The areas as an architect's model: a storey is a home, its material is the stage of its file, a lit window is a family at risk. */
class Neighbourhoods extends Widget
{
    protected static ?int $sort = 1;

    protected static bool $isLazy = false;

    protected string $view = 'filament.widgets.neighbourhoods';

    protected int|string|array $columnSpan = 'full';

    protected function getViewData(): array
    {
        $areas = app(AreaModel::class)->for(auth()->user());
        $lit = fn (array $more = []) => HousingUnitResource::getUrl('index', ['filters' => ['unsafe_occupied' => ['isActive' => true]] + $more]);

        return [
            'areas' => $areas,
            'lit' => array_sum(array_column($areas, 'lit')),
            'people' => number_format(array_sum(array_column($areas, 'people'))),
            'state' => ['areas' => array_map(fn (array $a) => ['id' => $a['id'], 'buildings' => $a['buildings']], $areas)],
            'litUrl' => $lit(),
            'areaUrl' => fn (array $a) => $a['lit'] ? $lit(['area' => ['value' => $a['id']]]) : HousingUnitResource::getUrl('index', ['filters' => ['area' => ['value' => $a['id']]]]),
        ];
    }
}
