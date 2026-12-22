<?php

namespace App\Filament\Widgets;

use App\Enums\Currency;
use App\Filament\Resources\Members\MemberResource;
use App\Filament\Resources\Payments\PaymentResource;
use App\Filament\Support\Fmt;
use App\Queries\GymStats;
use Filament\Widgets\Widget;

/** The gym in three figures, beside the door. */
class GymOverview extends Widget
{
    protected static ?int $sort = 2;

    protected string $view = 'filament.widgets.gym-overview';

    protected int|string|array $columnSpan = ['default' => 1, 'xl' => 3];

    protected function getViewData(): array
    {
        $revenue = GymStats::revenueThisMonth();

        return [
            'members' => GymStats::members(),
            'revenue' => Fmt::money((int) round($revenue['ils_minor'] / 100) * 100, Currency::ILS),
            'payments' => $revenue['count'],
            'bookings' => GymStats::bookingsToday(),
            'membersUrl' => MemberResource::getUrl('index'),
            'paymentsUrl' => PaymentResource::getUrl('index'),
        ];
    }
}
