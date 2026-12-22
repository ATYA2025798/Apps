<?php

namespace App\Filament\Resources\BloodRequests\Widgets;

use App\Enums\ResponseStatus;
use App\Enums\Urgency;
use App\Models\BloodRequest;
use Filament\Widgets\Widget;
use Illuminate\Database\Eloquent\Model;

/** One request on the rail: a bag for every unit it asks for, full once the donation is confirmed. */
class RequestBags extends Widget
{
    private const int MAX_BAGS = 10;

    protected static bool $isLazy = false;

    protected string $view = 'filament.widgets.request-bags';

    protected int|string|array $columnSpan = 'full';

    public ?Model $record = null;

    protected function getViewData(): array
    {
        /** @var BloodRequest $r */
        $r = $this->record->refresh()->load('hospital');
        // whoever was told the need is over is not on the way
        $answers = $r->responses()->whereNull('released_at')->toBase()->selectRaw('status, count(*) as c')->groupBy('status')->pluck('c', 'status');
        $bags = min(self::MAX_BAGS, $r->units_needed);
        // Above ten units the rail shows the same share instead of every bag.
        $full = $r->units_needed > self::MAX_BAGS ? (int) floor($bags * $r->units_received / $r->units_needed) : min($bags, $r->units_received);

        return [
            'r' => $r,
            'critical' => $r->isOpen() && $r->urgency === Urgency::Critical,
            'counts' => [
                'received' => $r->units_received,
                'missing' => $r->unitsRemaining(),
                'arrived' => (int) ($answers[ResponseStatus::Arrived->value] ?? 0),
                'coming' => (int) ($answers[ResponseStatus::Accepted->value] ?? 0),
            ],
            'notified' => $r->notifications()->count(),
            'scene' => ['bags' => array_map(fn (int $i) => [
                'id' => $i, 'label' => $r->blood_type->value, 'level' => $i < $full ? 1 : 0, 'critical' => false, 'plate' => false,
            ], range(0, max(1, $bags) - 1))],
        ];
    }
}
