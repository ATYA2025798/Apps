<?php

namespace App\Filament\Resources\PowerSources;

use App\Enums\SourceType;
use App\Filament\Concerns\LocalizedResource;
use App\Filament\Resources\PowerSources\Pages\ManagePowerSources;
use App\Models\PowerSource;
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
use Filament\Tables\Table;

class PowerSourceResource extends Resource
{
    use LocalizedResource;

    protected static ?string $model = PowerSource::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBolt;

    protected static ?int $navigationSort = 1;

    protected static function labelKey(): string
    {
        return 'power_source';
    }

    protected static function groupKey(): string
    {
        return 'network';
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('name')->label(__('admin.fields.name'))->required()->maxLength(120),
            Select::make('type')->label(__('admin.fields.source_type'))->options(SourceType::class)->required()->default('diesel'),
            TextInput::make('capacity_kva')->label(__('admin.fields.capacity_kva'))->numeric()->minValue(0)->maxValue(100000)->default(0)->suffix('kVA'),
            TextInput::make('location')->label(__('admin.fields.location'))->maxLength(190),
            Toggle::make('is_active')->label(__('admin.fields.is_active'))->default(true),
        ])->columns(2);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn ($query) => $query->withCount('lines'))
            ->columns([
                TextColumn::make('name')->label(__('admin.fields.name'))->searchable(),
                TextColumn::make('type')->label(__('admin.fields.source_type'))->badge(),
                TextColumn::make('capacity_kva')->label(__('admin.fields.capacity_kva'))->suffix(' kVA'),
                TextColumn::make('lines_count')->label(__('admin.resources.line.many')),
                TextColumn::make('location')->label(__('admin.fields.location'))->placeholder('-'),
                IconColumn::make('is_active')->label(__('admin.fields.is_active'))->boolean(),
            ])
            ->recordActions([EditAction::make(), DeleteAction::make()]);
    }

    public static function getPages(): array
    {
        return ['index' => ManagePowerSources::route('/')];
    }
}
