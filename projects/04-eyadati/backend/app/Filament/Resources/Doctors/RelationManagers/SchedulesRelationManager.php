<?php

namespace App\Filament\Resources\Doctors\RelationManagers;

use App\Enums\Weekday;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\TimePicker;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

/** Weekly working blocks (spec §2 schedules): day, from, to, slot length, walk-in capacity. */
class SchedulesRelationManager extends RelationManager
{
    protected static string $relationship = 'schedules';

    public static function getTitle(Model $ownerRecord, string $pageClass): string
    {
        return __('admin.resources.schedule.many');
    }

    protected static function getModelLabel(): ?string
    {
        return __('admin.resources.schedule.one');
    }

    protected static function getPluralModelLabel(): ?string
    {
        return __('admin.resources.schedule.many');
    }

    public function isReadOnly(): bool
    {
        return ! auth()->user()->can('manageSchedules', $this->getOwnerRecord());
    }

    public function form(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('weekday')->label(__('admin.fields.weekday'))->options(Weekday::class)->required(),
            TimePicker::make('starts_at')->label(__('admin.fields.starts_at'))->seconds(false)->format('H:i')->required(),
            TimePicker::make('ends_at')->label(__('admin.fields.ends_at'))->seconds(false)->format('H:i')->required()
                ->after('starts_at'),
            TextInput::make('slot_minutes')->label(__('admin.fields.slot_minutes'))->numeric()->minValue(5)->maxValue(120)->default(15)->required(),
            TextInput::make('walk_in_capacity')->label(__('admin.fields.walk_in_capacity'))->numeric()->minValue(0)->maxValue(200)->default(10)->required(),
        ])->columns(2);
    }

    public function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn ($query) => $query->orderByRaw("CASE weekday WHEN 'sat' THEN 0 WHEN 'sun' THEN 1 WHEN 'mon' THEN 2 WHEN 'tue' THEN 3 WHEN 'wed' THEN 4 WHEN 'thu' THEN 5 ELSE 6 END")->orderBy('starts_at'))
            ->columns([
                TextColumn::make('weekday')->label(__('admin.fields.weekday'))->extraAttributes(['class' => 'ui-name']),
                TextColumn::make('starts_at')->label(__('admin.fields.starts_at')),
                TextColumn::make('ends_at')->label(__('admin.fields.ends_at')),
                TextColumn::make('slot_minutes')->label(__('admin.fields.slot_minutes')),
                TextColumn::make('walk_in_capacity')->label(__('admin.fields.walk_in_capacity')),
            ])
            ->headerActions([CreateAction::make()])
            ->recordActions([EditAction::make(), DeleteAction::make()]);
    }
}
