<?php

namespace App\Filament\Widgets;

use App\Filament\Resources\Assessments\AssessmentResource;
use App\Filament\Resources\DuplicateFlags\DuplicateFlagResource;
use App\Filament\Resources\HousingUnits\HousingUnitResource;
use App\Queries\Stats;
use Filament\Widgets\Widget;

/** Spec §5 dashboard figures on one sheet: surveyed homes, estimated against funded cost, and what waits for a reviewer. */
class Overview extends Widget
{
    protected static ?int $sort = 2;

    protected string $view = 'filament.widgets.overview';

    protected int|string|array $columnSpan = 'full';

    protected function getViewData(): array
    {
        $user = auth()->user();
        $s = Stats::for($user);
        $estimated = $s->estimatedTotal();
        $funded = $s->fundedTotal();

        return [
            'staff' => $user->isAdmin() || $user->isReviewer(),
            'units' => array_sum($s->unitsByDamage()),
            'people' => $s->householdMembers(),
            'estimated' => $estimated,
            'funded' => $funded,
            'percent' => $estimated > 0 ? (int) round(100 * $funded / $estimated) : 0,
            'waiting' => $s->awaitingReview(),
            'flags' => $s->openFlags(),
            'urls' => [
                'units' => HousingUnitResource::getUrl('index'),
                'waiting' => AssessmentResource::getUrl('index'),
                'flags' => DuplicateFlagResource::getUrl('index'),
            ],
        ];
    }
}
