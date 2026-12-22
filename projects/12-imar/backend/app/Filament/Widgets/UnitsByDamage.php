<?php

namespace App\Filament\Widgets;

use App\Enums\DamageLevel;
use App\Queries\Stats;
use Filament\Widgets\Widget;

/** How badly the surveyed homes were hit, worst first. */
class UnitsByDamage extends Widget
{
    protected static ?int $sort = 4;

    protected string $view = 'filament.widgets.units-by-damage';

    protected int|string|array $columnSpan = ['default' => 'full', 'xl' => 5];

    protected function getViewData(): array
    {
        $by = Stats::for(auth()->user())->unitsByDamage();

        return ['by' => $by, 'top' => max(1, ...array_values($by)), 'levels' => DamageLevel::cases()];
    }
}
