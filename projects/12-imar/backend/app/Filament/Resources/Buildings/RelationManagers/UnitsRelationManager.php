<?php

namespace App\Filament\Resources\Buildings\RelationManagers;

use App\Filament\Resources\HousingUnits\HousingUnitResource;
use App\Models\HousingUnit;
use Filament\Actions\ViewAction;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class UnitsRelationManager extends RelationManager
{
    protected static string $relationship = 'units';

    public static function getTitle(Model $ownerRecord, string $pageClass): string
    {
        return __('admin.resources.housing_unit.many');
    }

    public function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->visibleTo(auth()->user())->with(['latestAssessment', 'case']))
            ->defaultSort('floor')
            ->columns([
                TextColumn::make('floor')->label(__('admin.fields.floor')),
                TextColumn::make('unit_number')->label(__('admin.fields.unit_number')),
                TextColumn::make('owner_name')->label(__('admin.fields.owner_name')),
                TextColumn::make('household_size')->label(__('admin.fields.household_size')),
                TextColumn::make('latestAssessment.damage_level')->label(__('admin.fields.damage_level'))->badge(),
                TextColumn::make('latestAssessment.status')->label(__('admin.fields.assessment_status'))->badge(),
                TextColumn::make('case.stage')->label(__('admin.fields.stage'))->badge()->placeholder('—'),
            ])
            ->recordActions([ViewAction::make()->url(fn (HousingUnit $r) => HousingUnitResource::getUrl('view', ['record' => $r]))]);
    }
}
