<?php

namespace App\Filament\Resources\Batches\RelationManagers;

use App\Filament\Support\Fmt;
use App\Models\MealClaim;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

class ClaimsRelationManager extends RelationManager
{
    protected static string $relationship = 'claims';

    public static function getTitle(Model $ownerRecord, string $pageClass): string
    {
        return __('admin.resources.claim.many');
    }

    public function isReadOnly(): bool
    {
        return true;
    }

    public function table(Table $table): Table
    {
        return $table
            ->defaultSort('claimed_at', 'desc')
            ->columns([
                TextColumn::make('household.card_number')->label(__('admin.fields.card_number'))->searchable(),
                TextColumn::make('household.head_name')->label(__('admin.fields.head_name'))->searchable(),
                TextColumn::make('portions')->label(__('admin.fields.portions')),
                TextColumn::make('point.name')->label(__('admin.fields.point')),
                TextColumn::make('distributor.name')->label(__('admin.fields.distributor')),
                TextColumn::make('claimed_at')->label(__('admin.fields.claimed_at'))->formatStateUsing(fn (MealClaim $record) => Fmt::local($record->claimed_at, 'H:i')),
                IconColumn::make('conflict_flag')->label(__('admin.fields.conflict'))->boolean()->trueColor('danger')->falseIcon(false),
                TextColumn::make('conflict_status')->label(__('admin.fields.conflict_status'))->badge()->placeholder('-'),
                IconColumn::make('is_late')->label(__('admin.fields.is_late'))->boolean()->falseIcon(false)->toggleable(),
            ])
            ->filters([
                SelectFilter::make('point_id')->label(__('admin.fields.point'))->relationship('point', 'name'),
                TernaryFilter::make('conflict_flag')->label(__('admin.fields.conflict')),
            ]);
    }
}
