<?php

namespace App\Filament\Resources\GymClasses;

use App\Actions\Classes\GenerateSessions;
use App\Actions\Classes\RescheduleSessions;
use App\Filament\Concerns\LocalizedResource;
use App\Filament\Resources\GymClasses\Pages\ManageGymClasses;
use App\Models\GymClass;
use BackedEnum;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class GymClassResource extends Resource
{
    use LocalizedResource;

    protected static ?string $model = GymClass::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCalendar;

    protected static ?int $navigationSort = 2;

    protected static function labelKey(): string
    {
        return 'gym_class';
    }

    protected static function groupKey(): string
    {
        return 'classes';
    }

    /** @return array<int, string> */
    public static function weekdays(): array
    {
        return collect([6, 0, 1, 2, 3, 4, 5])->mapWithKeys(fn ($d) => [$d => __('enums.weekday.'.$d)])->all();
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->columns(2)->components([
            TextInput::make('name')->label(__('admin.fields.name'))->required()->maxLength(80),
            Select::make('trainer_id')->label(__('admin.fields.trainer'))->relationship('trainer', 'id')
                ->getOptionLabelFromRecordUsing(fn ($record) => $record->user?->name)->preload()->required(),
            Select::make('section_id')->label(__('admin.fields.section'))->relationship('section', 'name')->preload()->required(),
            Select::make('weekday')->label(__('admin.fields.weekday'))->options(self::weekdays())->required(),
            TextInput::make('start_time')->label(__('admin.fields.start_time'))->required()->regex('/^([01]\d|2[0-3]):[0-5]\d$/')
                ->placeholder('18:00')->extraInputAttributes(['dir' => 'ltr']),
            TextInput::make('duration_minutes')->label(__('admin.fields.duration'))->numeric()->integer()->minValue(15)->maxValue(240)->default(60)->required(),
            TextInput::make('capacity')->label(__('admin.fields.capacity'))->numeric()->integer()->minValue(1)->maxValue(200)->required(),
            Toggle::make('is_active')->label(__('admin.fields.is_active'))->default(true),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('weekday')
            ->modifyQueryUsing(fn ($query) => $query->with(['trainer.user', 'section']))
            ->columns([
                TextColumn::make('name')->label(__('admin.fields.name'))->searchable()->extraAttributes(['class' => 'ui-name']),
                TextColumn::make('weekday')->label(__('admin.fields.weekday'))->formatStateUsing(fn ($state) => __('enums.weekday.'.$state))->sortable(),
                TextColumn::make('start_time')->label(__('admin.fields.start_time')),
                TextColumn::make('duration_minutes')->label(__('admin.fields.duration')),
                TextColumn::make('capacity')->label(__('admin.fields.capacity')),
                TextColumn::make('trainer.user.name')->label(__('admin.fields.trainer')),
                TextColumn::make('section.name')->label(__('admin.fields.section')),
                IconColumn::make('is_active')->label(__('admin.fields.is_active'))->boolean(),
            ])
            ->filters([
                SelectFilter::make('section_id')->label(__('admin.fields.section'))->relationship('section', 'name'),
            ])
            ->recordActions([EditAction::make()->after(function (GymClass $record) {
                app(RescheduleSessions::class)->handle($record);
                app(GenerateSessions::class)->handle(14, null, $record);
            })]);
    }

    public static function getPages(): array
    {
        return ['index' => ManageGymClasses::route('/')];
    }
}
