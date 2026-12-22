<?php

namespace App\Filament\Widgets;

use App\Enums\TicketStatus;
use App\Filament\Pages\IntakeWizard;
use App\Filament\Resources\Tickets\TicketResource;
use App\Queries\BenchNow;
use Filament\Widgets\Widget;

/** The repair bench with every open ticket on it. The scene and the stages under it come from the same BenchNow. */
class ShopOverview extends Widget
{
    protected static ?int $sort = 1;

    protected static bool $isLazy = false;

    protected string $view = 'filament.widgets.bench';

    protected int|string|array $columnSpan = 'full';

    public static function canView(): bool
    {
        return (bool) auth()->user()?->isFrontDesk();
    }

    protected function getViewData(): array
    {
        $bench = new BenchNow;
        $parts = $bench->count(TicketStatus::WaitingParts);
        $back = $bench->count(TicketStatus::RejectedByCustomer, TicketStatus::CannotRepair);
        $cracked = $bench->crackedReceived();
        $late = $bench->late(TicketStatus::Diagnosing);
        $notes = [
            'received' => $cracked ? trans_choice('admin.bench.cracked', $cracked) : null,
            'diagnosing' => $late ? trans_choice('admin.bench.late_here', $late) : null,
            'repair' => $parts ? trans_choice('admin.bench.parts', $parts) : null,
            'done' => $back ? trans_choice('admin.bench.back', $back) : null,
        ];

        return [
            'scene' => $bench->scene(),
            'total' => $bench->count(),
            'late' => $bench->late(),
            'intake' => IntakeWizard::getUrl(),
            'stages' => array_map(fn (string $s) => [
                'id' => $s,
                'count' => $s === 'done' ? $bench->count(TicketStatus::Ready) : $bench->in($s)->count(),
                'label' => __('admin.bench.'.$s),
                'note' => $notes[$s] ?? null,
                'url' => TicketResource::getUrl('index', ['filters' => ['status' => ['values' => array_column(BenchNow::STAGES[$s], 'value')]]]),
            ], array_keys(BenchNow::STAGES)),
        ];
    }
}
