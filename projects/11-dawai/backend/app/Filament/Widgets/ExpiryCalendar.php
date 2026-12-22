<?php

namespace App\Filament\Widgets;

use App\Filament\Resources\Batches\BatchResource;
use App\Queries\ExpiryCalendar as Calendar;
use Filament\Widgets\Widget;

/** Thirteen weeks of expiry dates as a blister pack: a pocket a day, a capsule where stock expires. */
class ExpiryCalendar extends Widget
{
    protected static ?int $sort = 1;

    protected static bool $isLazy = false;

    protected string $view = 'filament.widgets.expiry-calendar';

    protected int|string|array $columnSpan = 'full';

    protected function getViewData(): array
    {
        $data = app(Calendar::class)->for(auth()->user());

        return $data + [
            'soonUrl' => BatchResource::getUrl('index', ['filters' => ['band' => ['value' => 'd30']]]),
            'expiredUrl' => BatchResource::getUrl('index', ['filters' => ['band' => ['value' => 'expired']]]),
            'weekUrl' => fn (array $w) => BatchResource::getUrl('index', ['filters' => ['expires' => ['from' => $w['from'], 'to' => $w['to']]]]),
        ];
    }
}
