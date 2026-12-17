<?php

namespace App\Filament\Resources\Customers\RelationManagers;

use App\Models\Zone;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

class AddressesRelationManager extends RelationManager
{
    protected static string $relationship = 'addresses';

    public static function getTitle(Model $ownerRecord, string $pageClass): string
    {
        return __('admin.resources.address.many');
    }

    public function form(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('zone_id')->label(__('admin.fields.zone'))->options(fn () => Zone::query()->orderBy('name')->pluck('name', 'id'))->required(),
            Textarea::make('description')->label(__('admin.fields.address_description'))->required()->minLength(5)->maxLength(500)->rows(2),
            TextInput::make('lat')->label(__('admin.fields.lat'))->numeric()->minValue(-90)->maxValue(90)->requiredWith('lng'),
            TextInput::make('lng')->label(__('admin.fields.lng'))->numeric()->minValue(-180)->maxValue(180)->requiredWith('lat'),
        ])->columns(2);
    }

    public function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('zone.name')->label(__('admin.fields.zone')),
                TextColumn::make('description')->label(__('admin.fields.address_description'))->wrap(),
                TextColumn::make('pin')->label(__('admin.fields.pin'))->state(fn ($record) => $record->hasPin() ? '📍' : '—')
                    ->url(fn ($record) => $record->mapsUrl(), true),
                TextColumn::make('uses_count')->label(__('admin.fields.uses_count')),
                TextColumn::make('last_used_at')->label(__('admin.fields.last_used_at'))->since()->placeholder('—'),
            ])
            ->headerActions([CreateAction::make()->visible(fn () => auth()->user()->isStaff())])
            ->recordActions([
                EditAction::make()->visible(fn () => auth()->user()->isStaff()),
                DeleteAction::make()->visible(fn () => auth()->user()->isStaff()),
            ]);
    }
}
