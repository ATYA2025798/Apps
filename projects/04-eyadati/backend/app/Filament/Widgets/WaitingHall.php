<?php

namespace App\Filament\Widgets;

use App\Filament\Pages\QueueBoard;
use App\Queries\HallState;
use Filament\Widgets\Widget;
use Illuminate\Support\Arr;

/** The waiting hall as it stands now. The scene and the cells below it come from the same HallState. */
class WaitingHall extends Widget
{
    protected static ?int $sort = 1;

    protected static bool $isLazy = false;

    protected string $view = 'filament.widgets.waiting-hall';

    protected int|string|array $columnSpan = 'full';

    protected function getViewData(): array
    {
        $doors = HallState::for(auth()->user());

        return [
            'doors' => $doors,
            'scene' => ['doctors' => array_map(fn (array $d) => Arr::only($d, ['id', 'number', 'status', 'waiting']), $doors)],
            'board' => QueueBoard::getUrl(),
        ];
    }
}
