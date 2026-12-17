<?php

namespace App\Filament\Widgets;

use App\Enums\AssessmentStatus;
use App\Filament\Resources\Assessments\AssessmentResource;
use App\Models\Assessment;
use App\Support\Clock;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;

/** "Needs attention": the oldest assessments waiting for review (unsafe-occupied first). */
class ReviewQueue extends TableWidget
{
    protected static ?int $sort = 4;

    protected int|string|array $columnSpan = 'full';

    public static function canView(): bool
    {
        $u = auth()->user();

        return $u && ($u->isAdmin() || $u->isReviewer());
    }

    public function table(Table $table): Table
    {
        return $table
            ->heading(__('admin.widgets.review_queue'))
            ->query(fn () => Assessment::query()->visibleTo(auth()->user())->where('status', AssessmentStatus::Submitted->value)
                ->with(['unit.building.area', 'engineer'])
                ->orderByRaw('case when habitable = 0 and occupied = 1 then 0 else 1 end')->orderBy('submitted_at'))
            ->paginated([5])
            ->columns([
                TextColumn::make('unit.owner_name')->label(__('admin.fields.owner_name'))->description(fn (Assessment $a) => $a->unit?->label()),
                TextColumn::make('unit.building.area.name')->label(__('admin.fields.area')),
                TextColumn::make('damage_level')->label(__('admin.fields.damage_level'))->badge(),
                TextColumn::make('occupied')->label(__('admin.fields.safety'))->badge()
                    ->state(fn (Assessment $a) => ! $a->habitable && $a->occupied ? __('admin.widgets.unsafe_occupied') : null)->color('danger')->placeholder('—'),
                TextColumn::make('engineer.name')->label(__('admin.fields.engineer')),
                TextColumn::make('submitted_at')->label(__('admin.fields.waiting_since'))->since(Clock::TZ),
            ])
            ->recordActions([ViewAction::make()->label(__('admin.actions.review'))->url(fn (Assessment $a) => AssessmentResource::getUrl('view', ['record' => $a]))]);
    }
}
