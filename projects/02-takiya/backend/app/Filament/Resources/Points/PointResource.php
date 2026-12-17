<?php

namespace App\Filament\Resources\Points;

use App\Enums\Role;
use App\Filament\Concerns\LocalizedResource;
use App\Filament\Resources\Points\Pages\ManagePoints;
use App\Models\DistributionPoint;
use App\Models\User;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class PointResource extends Resource
{
    use LocalizedResource;

    protected static ?string $model = DistributionPoint::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedMapPin;

    protected static ?int $navigationSort = 3;

    protected static ?string $recordTitleAttribute = 'name';

    protected static function labelKey(): string
    {
        return 'point';
    }

    protected static function groupKey(): string
    {
        return 'distribution';
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('name')->label(__('admin.fields.name'))->required()->maxLength(255),
            TextInput::make('area')->label(__('admin.fields.area'))->required()->maxLength(255),
            TextInput::make('lat')->label(__('admin.fields.lat'))->numeric()->minValue(-90)->maxValue(90)->extraInputAttributes(['dir' => 'ltr']),
            TextInput::make('lng')->label(__('admin.fields.lng'))->numeric()->minValue(-180)->maxValue(180)->extraInputAttributes(['dir' => 'ltr']),
            Select::make('manager_id')->label(__('admin.fields.manager'))->relationship('manager', 'name')->searchable()->preload(),
            Select::make('distributors')->label(__('admin.fields.distributors'))->multiple()->preload()
                ->relationship('distributors', 'name', fn (Builder $q) => $q->role(Role::Distributor->value)),
            Toggle::make('is_active')->label(__('admin.fields.is_active'))->default(true),
        ])->columns(2);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')->label(__('admin.fields.name'))->searchable()->sortable(),
                TextColumn::make('area')->label(__('admin.fields.area'))->searchable(),
                TextColumn::make('households_count')->counts('households')->label(__('admin.resources.household.many'))->sortable(),
                TextColumn::make('distributors.name')->label(__('admin.fields.distributors'))->badge(),
                TextColumn::make('manager.name')->label(__('admin.fields.manager')),
                IconColumn::make('is_active')->label(__('admin.fields.is_active'))->boolean(),
            ])
            ->filters([TernaryFilter::make('is_active')->label(__('admin.fields.is_active'))])
            ->recordActions([EditAction::make(), DeleteAction::make()]);
    }

    public static function getPages(): array
    {
        return ['index' => ManagePoints::route('/')];
    }
}
