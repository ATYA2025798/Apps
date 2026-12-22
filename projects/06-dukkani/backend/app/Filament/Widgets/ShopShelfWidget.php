<?php

namespace App\Filament\Widgets;

use App\Filament\Resources\Products\ProductResource;
use App\Queries\ShopShelf;
use Filament\Widgets\Widget;

/** One bay per category. The scene and the cells below it come from the same ShopShelf. */
class ShopShelfWidget extends Widget
{
    protected static ?int $sort = 1;

    protected static bool $isLazy = false;

    protected string $view = 'filament.widgets.shop-shelf';

    protected int|string|array $columnSpan = 'full';

    protected function getViewData(): array
    {
        $bays = ShopShelf::for(auth()->user()->shop_id);

        return [
            'bays' => array_map(fn (array $b) => $b + ['url' => ProductResource::getUrl('index', ['filters' => array_filter([
                'category_id' => ['value' => $b['id']],
                'low' => $b['low'] ? ['isActive' => true] : null,
            ])])], $bays),
            'low' => array_sum(array_column($bays, 'low')),
            'scene' => ['bays' => array_map(fn (array $b) => ['id' => $b['id'], 'kind' => $b['kind'], 'total' => $b['total'], 'low' => $b['low']], $bays)],
        ];
    }
}
