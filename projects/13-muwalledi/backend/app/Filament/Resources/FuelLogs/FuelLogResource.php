<?php

namespace App\Filament\Resources\FuelLogs;

use App\Filament\Concerns\LocalizedResource;
use App\Filament\Resources\FuelLogs\Pages\ManageFuelLogs;
use App\Filament\Support\Fmt;
use App\Models\FuelLog;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\Summarizers\Sum;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class FuelLogResource extends Resource
{
    use LocalizedResource;

    protected static ?string $model = FuelLog::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedFire;

    protected static ?int $navigationSort = 1;

    protected static function labelKey(): string
    {
        return 'fuel_log';
    }

    protected static function groupKey(): string
    {
        return 'costs';
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('power_source_id')->label(__('admin.fields.power_source'))->relationship('powerSource', 'name')->required()->preload(),
            DatePicker::make('logged_on')->label(__('admin.fields.date'))->required()->default(now(config('muwalledi.display_timezone'))->toDateString()),
            TextInput::make('liters')->label(__('admin.fields.liters'))->numeric()->integer()->minValue(1)->required()->suffix('L'),
            Fmt::moneyInput('price_per_liter_minor', __('admin.fields.price_per_liter'))->required(),
            TextInput::make('run_hours')->label(__('admin.fields.run_hours'))->numeric()->minValue(0),
            TextInput::make('kwh_produced')->label(__('admin.fields.kwh_produced'))->numeric()->integer()->minValue(0)->suffix('kWh'),
            TextInput::make('notes')->label(__('admin.fields.notes'))->maxLength(190)->columnSpanFull(),
        ])->columns(2);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('logged_on', 'desc')
            ->modifyQueryUsing(fn ($query) => $query->with('powerSource'))
            ->columns([
                TextColumn::make('logged_on')->label(__('admin.fields.date'))->date('Y-m-d')->sortable(),
                TextColumn::make('powerSource.name')->label(__('admin.fields.power_source')),
                TextColumn::make('liters')->label(__('admin.fields.liters'))->suffix(' L')->summarize(Sum::make()->label('')),
                TextColumn::make('price_per_liter_minor')->label(__('admin.fields.price_per_liter'))->formatStateUsing(fn ($state) => Fmt::money($state)),
                TextColumn::make('total_minor')->label(__('admin.fields.total'))->formatStateUsing(fn ($state) => Fmt::money($state))
                    ->summarize(Sum::make()->label('')->formatStateUsing(fn ($state) => Fmt::money((int) $state))),
                TextColumn::make('kwh_produced')->label(__('admin.fields.kwh_produced'))->placeholder('-'),
                TextColumn::make('run_hours')->label(__('admin.fields.run_hours'))->placeholder('-')->toggleable(),
            ])
            ->filters([SelectFilter::make('power_source_id')->label(__('admin.fields.power_source'))->relationship('powerSource', 'name')])
            ->recordActions([EditAction::make(), DeleteAction::make()]);
    }

    public static function getPages(): array
    {
        return ['index' => ManageFuelLogs::route('/')];
    }
}
