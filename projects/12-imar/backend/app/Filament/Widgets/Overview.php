<?php

namespace App\Filament\Widgets;

use App\Filament\Resources\Assessments\AssessmentResource;
use App\Filament\Resources\DuplicateFlags\DuplicateFlagResource;
use App\Filament\Resources\HousingUnits\HousingUnitResource;
use App\Queries\Stats;
use App\Support\Money;
use Filament\Support\Icons\Heroicon;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

/** Spec §5 dashboard: units by damage, awaiting review, open duplicates, estimated vs funded cost, + unsafe-occupied. */
class Overview extends StatsOverviewWidget
{
    protected static ?int $sort = 1;

    protected ?string $pollingInterval = '60s';

    protected int|array|null $columns = ['md' => 2, 'xl' => 3];

    protected function getStats(): array
    {
        $user = auth()->user();
        $s = Stats::for($user);
        $damage = $s->unitsByDamage();
        $staff = $user->isAdmin() || $user->isReviewer();
        $estimated = $s->estimatedTotal();
        $funded = $s->fundedTotal();

        $stats = [
            Stat::make(__('admin.widgets.units'), number_format(array_sum($damage)))
                ->description(__('admin.widgets.units_desc', ['total' => $damage['total'], 'severe' => $damage['severe'], 'partial' => $damage['partial']]))
                ->icon(Heroicon::OutlinedHome)->color('primary')->url(HousingUnitResource::getUrl('index')),
            Stat::make(__('admin.widgets.unsafe_occupied'), number_format($s->unsafeOccupied()))
                ->description(__('admin.widgets.unsafe_occupied_desc'))->icon(Heroicon::OutlinedExclamationTriangle)->color('danger')
                ->url(HousingUnitResource::getUrl('index', ['filters' => ['unsafe_occupied' => ['isActive' => true]]])),
            Stat::make(__('admin.widgets.cost'), Money::format($estimated))
                ->description(__('admin.widgets.cost_desc', ['funded' => Money::format($funded), 'pct' => $estimated > 0 ? round(100 * $funded / $estimated) : 0]))
                ->icon(Heroicon::OutlinedBanknotes)->color('success'),
        ];
        if ($staff) {
            $stats[] = Stat::make(__('admin.widgets.awaiting_review'), number_format($s->awaitingReview()))
                ->description(__('admin.widgets.awaiting_review_desc'))->icon(Heroicon::OutlinedInboxArrowDown)->color('warning')
                ->url(AssessmentResource::getUrl('index'));
            $stats[] = Stat::make(__('admin.widgets.open_flags'), number_format($s->openFlags()))
                ->description(__('admin.widgets.open_flags_desc'))->icon(Heroicon::OutlinedDocumentDuplicate)->color('danger')
                ->url(DuplicateFlagResource::getUrl('index'));
            $stats[] = Stat::make(__('admin.widgets.people'), number_format($s->householdMembers()))
                ->description(__('admin.widgets.people_desc'))->icon(Heroicon::OutlinedUserGroup)->color('info');
        }

        return $stats;
    }
}
