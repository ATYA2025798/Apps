<?php

namespace App\Filament\Widgets;

use App\Filament\Resources\BloodRequests\BloodRequestResource;
use App\Queries\BloodRail;
use Filament\Widgets\Widget;

/** One bag per blood group. The scene and the cells below it come from the same BloodRail. */
class BloodRailWidget extends Widget
{
    protected static ?int $sort = 1;

    protected static bool $isLazy = false;

    protected string $view = 'filament.widgets.blood-rail';

    protected int|string|array $columnSpan = 'full';

    protected function getViewData(): array
    {
        $groups = BloodRail::for(auth()->user());

        return [
            'groups' => array_map(fn (array $g) => $g + [
                'url' => BloodRequestResource::getUrl('index', ['filters' => ['blood_type' => ['value' => $g['type']]]]),
            ], $groups),
            'any' => array_sum(array_column($groups, 'requests')) > 0,
            'scene' => ['bags' => array_map(fn (array $g) => [
                'id' => $g['type'],
                'label' => $g['type'],
                'level' => $g['needed'] ? round($g['received'] / $g['needed'], 3) : null,
                'critical' => $g['critical'] > 0,
            ], $groups)],
        ];
    }
}
