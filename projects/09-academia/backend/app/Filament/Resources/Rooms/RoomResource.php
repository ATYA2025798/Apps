<?php

namespace App\Filament\Resources\Rooms;

use App\Filament\Concerns\LocalizedResource;
use App\Filament\Resources\Rooms\Pages\ManageRooms;
use App\Models\Room;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class RoomResource extends Resource
{
    use LocalizedResource;

    protected static ?string $model = Room::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBuildingOffice;

    protected static ?int $navigationSort = 4;

    protected static function labelKey(): string
    {
        return 'room';
    }

    protected static function groupKey(): string
    {
        return 'academy';
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('name')->label(__('admin.fields.name'))->required()->maxLength(255),
            TextInput::make('capacity')->label(__('admin.fields.capacity'))->numeric()->minValue(1)->maxValue(500)->required(),
            TextInput::make('location')->label(__('admin.fields.location'))->maxLength(255),
            Toggle::make('has_screen')->label(__('admin.fields.has_screen'))->default(true),
        ])->columns(2);
    }

    public static function table(Table $table): Table
    {
        return $table->columns([
            TextColumn::make('name')->label(__('admin.fields.name'))->searchable(),
            TextColumn::make('capacity')->label(__('admin.fields.capacity')),
            TextColumn::make('location')->label(__('admin.fields.location')),
            IconColumn::make('has_screen')->label(__('admin.fields.has_screen'))->boolean(),
            TextColumn::make('groups_count')->counts('groups')->label(__('admin.resources.group.many')),
        ])->recordActions([EditAction::make(), DeleteAction::make()]);
    }

    public static function getPages(): array
    {
        return ['index' => ManageRooms::route('/')];
    }
}
