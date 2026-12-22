<?php

namespace App\Filament\Widgets;

use App\Filament\Resources\Deliveries\DeliveryResource;
use App\Filament\Resources\Payments\PaymentResource;
use App\Models\Payment;
use App\Queries\MonthJourney;
use App\Support\Period;
use Filament\Widgets\Widget;

/** The month's sponsorships as envelopes at five stations (3D scene + the same numbers as links). */
class MonthStage extends Widget
{
    protected static ?int $sort = 1;

    protected static bool $isLazy = false;

    protected int|string|array $columnSpan = 'full';

    protected string $view = 'filament.widgets.month-stage';

    public string $month = '';

    public function mount(): void
    {
        $this->month = Period::currentMonth();
    }

    public function shift(int $by): void
    {
        $month = Period::startOfMonth($this->month)->addMonths($by <=> 0)->format('Y-m');
        if ($month >= $this->firstMonth() && $month <= Period::currentMonth()) {
            $this->month = $month;
        }
    }

    protected function getViewData(): array
    {
        $month = Period::isValidMonth($this->month) ? $this->month : Period::currentMonth();
        $j = app(MonthJourney::class)->get($month);
        $deliveries = fn (string $tab, array $more = []) => DeliveryResource::getUrl('index', ['tab' => $tab, 'filters' => ['period_month' => ['value' => $month]] + $more]);

        return [
            'journey' => $j,
            'title' => Period::label($month),
            'hasPrevious' => $month > $this->firstMonth(),
            'hasNext' => $month < Period::currentMonth(),
            'urls' => [
                'deliver' => PaymentResource::getUrl('index', ['filters' => ['period_month' => ['value' => $month], 'due' => ['isActive' => true]]]),
                'upload' => $deliveries('awaiting_video'),
                'review' => $deliveries('awaiting_review'),
                'unopened' => $deliveries('approved', ['watched' => ['value' => '0']]),
                'watched' => $deliveries('approved', ['watched' => ['value' => '1']]),
            ],
        ];
    }

    private function firstMonth(): string
    {
        return Payment::query()->min('period_month') ?? Period::currentMonth();
    }
}
