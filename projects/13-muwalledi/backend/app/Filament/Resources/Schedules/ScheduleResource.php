<?php

namespace App\Filament\Resources\Schedules;

use App\Filament\Concerns\LocalizedResource;
use App\Filament\Resources\Schedules\Pages\ManageSchedules;
use App\Models\Schedule;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TimePicker;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

/** Operating hours per source — shown to subscribers in the app. */
class ScheduleResource extends Resource
{
    use LocalizedResource;

    protected static ?string $model = Schedule::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedClock;

    protected static ?int $navigationSort = 4;

    protected static function labelKey(): string
    {
        return 'schedule';
    }

    protected static function groupKey(): string
    {
        return 'network';
    }

    /** @return array<int, string> Carbon dayOfWeek → name, week starting Saturday */
    public static function dayOptions(): array
    {
        return collect([6, 0, 1, 2, 3, 4, 5])->mapWithKeys(fn ($d) => [$d => __('admin.days.'.$d)])->all();
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('power_source_id')->label(__('admin.fields.power_source'))->relationship('powerSource', 'name')->required()->preload(),
            Toggle::make('is_active')->label(__('admin.fields.is_active'))->default(true),
            CheckboxList::make('days')->label(__('admin.fields.days'))->options(fn () => self::dayOptions())->columns(7)->required()
                ->default([0, 1, 2, 3, 4, 5, 6])->columnSpanFull(),
            TimePicker::make('starts_at')->label(__('admin.fields.from_time'))->seconds(false)->required(),
            TimePicker::make('ends_at')->label(__('admin.fields.to_time'))->seconds(false)->required(),
        ])->columns(2);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn ($query) => $query->with('powerSource'))
            ->columns([
                TextColumn::make('powerSource.name')->label(__('admin.fields.power_source')),
                TextColumn::make('days')->label(__('admin.fields.days'))
                    ->state(fn (Schedule $record) => count($record->days) === 7 ? __('admin.days.all') : collect($record->days)->map(fn ($d) => __('admin.days.'.$d))->implode(__('muwalledi.list_separator'))),
                TextColumn::make('starts_at')->label(__('admin.fields.from_time'))->formatStateUsing(fn ($state) => substr((string) $state, 0, 5)),
                TextColumn::make('ends_at')->label(__('admin.fields.to_time'))->formatStateUsing(fn ($state) => substr((string) $state, 0, 5)),
                IconColumn::make('is_active')->label(__('admin.fields.is_active'))->boolean(),
            ])
            ->recordActions([EditAction::make(), DeleteAction::make()]);
    }

    public static function getPages(): array
    {
        return ['index' => ManageSchedules::route('/')];
    }
}
