<?php

namespace App\Filament\Widgets;

use App\Models\Setting;
use App\Queries\DashboardKpis;
use Filament\Widgets\Widget;

/** Cost, average sale price and the official cap of one kWh, drawn on a single scale. */
class PriceRuler extends Widget
{
    protected static ?int $sort = 4;

    protected int|string|array $columnSpan = ['default' => 'full', 'xl' => 4];

    protected string $view = 'filament.widgets.price-ruler';

    protected function getViewData(): array
    {
        ['cost' => $cost, 'sale' => $sale] = app(DashboardKpis::class)->costVsSale();
        $cap = Setting::int('official_cap_per_kwh');
        $scale = max($cap, (int) $sale, (int) $cost, 1) * 1.08;

        $at = fn (?int $v) => round((int) $v * 100 / $scale, 2);

        return ['cost' => $cost, 'sale' => $sale, 'cap' => $cap, 'at' => $at, 'marks' => self::marks($at($sale), $at($cap), $at($cost))];
    }

    /**
     * Heights of the three labels in % of the ruler. Sale and cap keep their sides; cost takes the side with more room,
     * and the lower of two neighbours moves down until both can be read.
     *
     * @return array{side:string, sale:float, cap:float, cost:float}
     */
    public static function marks(float $sale, float $cap, float $cost, float $gap = 23): array
    {
        $side = abs($cost - $cap) > abs($cost - $sale) ? 'end' : 'start';
        $other = $side === 'end' ? $cap : $sale;
        if (abs($cost - $other) < $gap) {
            $cost > $other ? $other = $cost - $gap : $cost = $other - $gap;
        }

        return ['side' => $side, 'sale' => $side === 'start' ? $other : $sale, 'cap' => $side === 'end' ? $other : $cap, 'cost' => $cost];
    }
}
