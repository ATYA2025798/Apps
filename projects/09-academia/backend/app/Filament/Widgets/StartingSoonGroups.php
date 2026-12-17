<?php

namespace App\Filament\Widgets;

use App\Enums\GroupStatus;
use App\Filament\Resources\Groups\GroupResource;
use App\Models\Group;
use App\Support\Clock;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;

class StartingSoonGroups extends TableWidget
{
    protected static ?int $sort = 3;

    public static function canView(): bool
    {
        return (bool) auth()->user()?->isOffice();
    }

    public function table(Table $table): Table
    {
        return $table
            ->heading(__('admin.widgets.starting_soon'))
            ->query(Group::query()->where('status', GroupStatus::Open->value)->whereDate('start_date', '>=', Clock::today())
                ->with(['course', 'trainer'])->withCount('attendingEnrollments')->orderBy('start_date'))
            ->columns([
                TextColumn::make('code')->label(__('admin.fields.code')),
                TextColumn::make('course.title')->label(__('admin.fields.course'))->wrap(),
                TextColumn::make('trainer.name')->label(__('admin.fields.trainer')),
                TextColumn::make('start_date')->label(__('admin.fields.start_date'))->date('Y-m-d')->description(fn (Group $g) => $g->start_date->diffForHumans()),
                TextColumn::make('attending_enrollments_count')->label(__('admin.fields.seats'))->state(fn (Group $g) => $g->attending_enrollments_count.' / '.$g->capacity),
            ])
            ->recordUrl(fn (Group $g) => GroupResource::getUrl('view', ['record' => $g]))
            ->paginated(false);
    }
}
