<?php

namespace App\Filament\Widgets;

use App\Queries\NetworkStatus;
use App\Support\LocalTime;
use Filament\Widgets\Widget;
use Illuminate\Support\Collection;

/** The network as a 3D night model: a street is lit while its source is scheduled to run. */
class NetworkStage extends Widget
{
    /** Subscribers represented by one house in the model. */
    private const HOUSE = 10;

    protected static ?int $sort = 1;

    protected static bool $isLazy = false;

    protected int|string|array $columnSpan = ['default' => 'full', 'xl' => 8];

    protected string $view = 'filament.widgets.network-stage';

    public static function canView(): bool
    {
        return (bool) auth()->user()?->isStaff();
    }

    protected function getViewData(): array
    {
        $sources = app(NetworkStatus::class)->sources();

        return ['sources' => $sources, 'scene' => $this->scene($sources), 'today' => LocalTime::today()];
    }

    /** @return array<string, mixed> */
    private function scene(Collection $sources): array
    {
        return ['sources' => $sources->map(fn (array $s) => [
            'id' => $s['id'], 'type' => $s['type'], 'on' => $s['on'],
            'lines' => array_map(fn (array $l) => ['id' => $l['id'], 'on' => $l['on'], 'houses' => (int) ceil($l['subscribers'] / self::HOUSE)], $s['lines']),
        ])->all()];
    }
}
