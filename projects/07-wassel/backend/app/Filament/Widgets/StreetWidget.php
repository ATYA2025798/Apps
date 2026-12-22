<?php

namespace App\Filament\Widgets;

use App\Filament\Pages\DispatchBoard;
use App\Filament\Resources\Orders\OrderResource;
use App\Queries\StreetNow;
use Filament\Widgets\Widget;

/** The street with every open order on it. The scene and the stages under it come from the same StreetNow. */
class StreetWidget extends Widget
{
    protected static ?int $sort = 1;

    protected static bool $isLazy = false;

    protected string $view = 'filament.widgets.street';

    protected int|string|array $columnSpan = 'full';

    protected function getViewData(): array
    {
        $user = auth()->user();
        $street = new StreetNow($user);
        $scene = $street->scene();
        $count = fn (string $s): int => is_array($scene[$s]) ? array_sum(array_column($scene[$s], 1)) : $scene[$s];
        $oldest = $street->oldestWaiting();

        $note = fn (string $s): ?string => match (true) {
            $count($s) === 0 => null,
            is_array($scene[$s]) => $user->isStaff() ? trans_choice('admin.street.drivers', count($scene[$s])) : null,
            $s === 'new' && $oldest => __('admin.street.oldest', ['ago' => $oldest->created_at->diffForHumans()]),
            $s === 'failed' => __('admin.street.decide'),
            default => null,
        };

        return [
            'scene' => $scene,
            'waiting' => $count('new'),
            'moving' => $count('assigned') + $count('picked_up') + $count('on_the_way'),
            'board' => $user->isStaff() ? DispatchBoard::getUrl() : null,
            'stages' => array_map(fn (string $s) => [
                'id' => $s,
                'count' => $count($s),
                'label' => __('admin.street.'.$s),
                'note' => $note($s),
                'url' => OrderResource::getUrl('index', ['filters' => ['status' => ['values' => [$s]]]]),
            ], array_keys($scene)),
        ];
    }
}
