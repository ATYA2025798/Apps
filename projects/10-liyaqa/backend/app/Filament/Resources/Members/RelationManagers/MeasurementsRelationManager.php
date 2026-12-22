<?php

namespace App\Filament\Resources\Members\RelationManagers;

use App\Models\Measurement;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

/** Read-only in the dashboard: trainers record measurements from the app. */
class MeasurementsRelationManager extends RelationManager
{
    protected static string $relationship = 'measurements';

    public static function getTitle(Model $ownerRecord, string $pageClass): string
    {
        return __('admin.resources.measurement.many');
    }

    public function isReadOnly(): bool
    {
        return true;
    }

    public function table(Table $table): Table
    {
        return $table
            ->defaultSort('measured_on', 'desc')
            ->columns([
                TextColumn::make('measured_on')->label(__('admin.fields.measured_on')),
                TextColumn::make('weight_kg')->label(__('admin.fields.weight')),
                TextColumn::make('body_fat_pct')->label(__('admin.fields.body_fat')),
                TextColumn::make('circumferences')->label(__('admin.actions.circ.title'))->wrap()
                    ->state(fn (Measurement $r) => collect($r->circumferences ?? [])->map(fn ($v, $k) => __("admin.actions.circ.$k")." $v")->implode(app()->getLocale() === 'ar' ? '، ' : ', ')),
                TextColumn::make('trainer.user.name')->label(__('admin.fields.trainer')),
            ]);
    }
}
