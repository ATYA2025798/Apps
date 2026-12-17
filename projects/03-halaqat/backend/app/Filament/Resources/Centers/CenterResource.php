<?php

namespace App\Filament\Resources\Centers;

use App\Filament\Concerns\LocalizedResource;
use App\Filament\Concerns\ScopesToUser;
use App\Filament\Resources\Centers\Pages\ManageCenters;
use App\Models\Center;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class CenterResource extends Resource
{
    use LocalizedResource, ScopesToUser;

    protected static ?string $model = Center::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBuildingLibrary;

    protected static ?int $navigationSort = 1;

    protected static ?string $recordTitleAttribute = 'name';

    protected static function labelKey(): string
    {
        return 'center';
    }

    protected static function groupKey(): string
    {
        return 'org';
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('name')->label(__('admin.fields.name'))->required()->maxLength(255),
            TextInput::make('phone')->label(__('admin.fields.phone'))->tel()->regex('/^(05\d{8}|\+[1-9]\d{7,14})$/')->extraInputAttributes(['dir' => 'ltr']),
            TextInput::make('address')->label(__('admin.fields.address'))->maxLength(255)->columnSpanFull(),
        ])->columns(2);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')->label(__('admin.fields.name'))->searchable()->sortable(),
                TextColumn::make('address')->label(__('admin.fields.address')),
                TextColumn::make('circles_count')->counts('circles')->label(__('admin.fields.circles_count')),
                TextColumn::make('students_count')->counts('students')->label(__('admin.fields.students')),
            ])
            ->recordActions([EditAction::make(), DeleteAction::make()]);
    }

    public static function getPages(): array
    {
        return ['index' => ManageCenters::route('/')];
    }
}
