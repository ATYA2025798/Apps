<?php

namespace App\Filament\Widgets;

use App\Enums\RequestStatus;
use App\Filament\Resources\BloodRequests\BloodRequestResource;
use App\Models\BloodRequest;
use Filament\Widgets\Widget;

/** Requests still short of blood, also those whose time ran out in the last day: critical first, then whichever closes sooner. */
class ChaseFirst extends Widget
{
    protected static ?int $sort = 3;

    protected string $view = 'filament.widgets.chase-first';

    protected int|string|array $columnSpan = ['default' => 1, 'xl' => 7];

    protected function getViewData(): array
    {
        return [
            'requests' => BloodRequest::query()->visibleTo(auth()->user())->with('hospital')
                ->where(fn ($q) => $q->where(fn ($o) => $o->open())->orWhere(fn ($e) => $e->where('status', RequestStatus::Expired->value)->where('closed_at', '>', now()->subDay())))
                ->whereColumn('units_received', '<', 'units_needed')
                ->orderByRaw("case urgency when 'critical' then 0 when 'urgent' then 1 else 2 end")
                ->orderBy('expires_at')->limit(6)->get(),
            'all' => BloodRequestResource::getUrl('index'),
        ];
    }
}
