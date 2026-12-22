<?php

namespace App\Filament\Widgets;

use App\Enums\ConflictStatus;
use App\Filament\Resources\Conflicts\ConflictResource;
use App\Filament\Support\Fmt;
use App\Models\MealClaim;
use Filament\Actions\Action;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;

/** Households recorded twice for the same batch: the kitchen manager decides which claim counts. */
class PendingConflicts extends TableWidget
{
    protected static ?int $sort = 2;

    protected int|string|array $columnSpan = ['default' => 'full', 'xl' => 7];

    public function table(Table $table): Table
    {
        return $table
            ->heading(__('admin.widgets.pending_conflicts'))
            ->query(MealClaim::query()->where('conflict_flag', true)->where('conflict_status', ConflictStatus::Pending)
                ->with(['household', 'point', 'conflictOf.point'])->latest('claimed_at'))
            ->paginated([5])
            ->emptyStateHeading(__('admin.widgets.no_conflicts'))
            ->emptyStateIcon(Heroicon::OutlinedCheck)
            ->emptyStateDescription(null)
            ->recordUrl(ConflictResource::getUrl('index'))
            ->columns([
                TextColumn::make('household.head_name')->label(__('admin.fields.head_name'))->description(fn (MealClaim $record) => $record->household?->card_number),
                TextColumn::make('first')->label(__('admin.fields.first_claim'))->state(fn (MealClaim $record) => $record->conflictOf?->point?->name ?? '-')
                    ->description(fn (MealClaim $record) => Fmt::local($record->conflictOf?->claimed_at, 'H:i')),
                TextColumn::make('point.name')->label(__('admin.fields.second_claim'))->description(fn (MealClaim $record) => Fmt::local($record->claimed_at, 'H:i')),
            ])
            ->recordActions([
                Action::make('review')->label(__('admin.actions.review'))->link()->url(ConflictResource::getUrl('index')),
            ]);
    }
}
