<?php

namespace App\Filament\Resources\Members\RelationManagers;

use App\Filament\Support\Fmt;
use App\Models\CheckIn;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

class CheckInsRelationManager extends RelationManager
{
    protected static string $relationship = 'checkIns';

    public static function getTitle(Model $ownerRecord, string $pageClass): string
    {
        return __('admin.resources.check_in.many');
    }

    public function isReadOnly(): bool
    {
        return true;
    }

    public function table(Table $table): Table
    {
        return $table
            ->defaultSort('checked_at', 'desc')
            ->columns([
                TextColumn::make('checked_at')->label(__('admin.fields.checked_at'))->formatStateUsing(fn (CheckIn $r) => Fmt::local($r->checked_at)),
                TextColumn::make('result')->label(__('admin.fields.result'))->badge(),
                TextColumn::make('reason')->label(__('admin.fields.reason'))->badge()->placeholder('—'),
                IconColumn::make('counted')->label(__('admin.fields.counted'))->boolean(),
                TextColumn::make('section.name')->label(__('admin.fields.section')),
            ]);
    }
}
