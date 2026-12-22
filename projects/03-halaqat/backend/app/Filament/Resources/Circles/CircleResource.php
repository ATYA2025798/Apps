<?php

namespace App\Filament\Resources\Circles;

use App\Enums\Gender;
use App\Enums\Role;
use App\Enums\Weekday;
use App\Filament\Concerns\LocalizedResource;
use App\Filament\Concerns\ScopesToUser;
use App\Filament\Resources\Circles\Pages\ManageCircles;
use App\Models\Center;
use App\Models\Circle;
use App\Models\User;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\TimePicker;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class CircleResource extends Resource
{
    use LocalizedResource, ScopesToUser;

    protected static ?string $model = Circle::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUserGroup;

    protected static ?int $navigationSort = 2;

    protected static ?string $recordTitleAttribute = 'name';

    protected static function labelKey(): string
    {
        return 'circle';
    }

    protected static function groupKey(): string
    {
        return 'org';
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('center_id')->label(__('admin.fields.center'))->required()->live()
                ->options(fn () => Center::query()->visibleTo(auth()->user())->pluck('name', 'id'))
                ->default(fn () => auth()->user()->center_id),
            TextInput::make('name')->label(__('admin.fields.name'))->required()->maxLength(255),
            Select::make('teacher_id')->label(__('admin.fields.teacher'))->searchable()
                ->options(fn (Get $get) => User::role(Role::Teacher->value)->where('is_active', true)
                    ->when($get('center_id'), fn ($q, $c) => $q->where('center_id', $c))->pluck('name', 'id')),
            Select::make('gender')->label(__('admin.fields.gender'))->options(Gender::class),
            TimePicker::make('starts_at')->label(__('admin.fields.starts_at'))->seconds(false),
            TimePicker::make('ends_at')->label(__('admin.fields.ends_at'))->seconds(false)->after('starts_at'),
            CheckboxList::make('days')->label(__('admin.fields.days'))->options(Weekday::class)->columns(4)->columnSpanFull(),
            Toggle::make('is_active')->label(__('admin.fields.is_active'))->default(true),
        ])->columns(2);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')->label(__('admin.fields.name'))->searchable()->sortable()->extraAttributes(['class' => 'ui-name']),
                TextColumn::make('center.name')->label(__('admin.fields.center'))->sortable(),
                TextColumn::make('teacher.name')->label(__('admin.fields.teacher'))->searchable(),
                TextColumn::make('students_count')->counts('students')->label(__('admin.fields.students'))->sortable(),
                TextColumn::make('starts_at')->label(__('admin.fields.starts_at'))->time('H:i'),
                TextColumn::make('days')->label(__('admin.fields.days'))->wrap()
                    ->formatStateUsing(fn (string $state) => Weekday::tryFrom($state)?->label() ?? $state),
                IconColumn::make('is_active')->label(__('admin.fields.is_active'))->boolean(),
            ])
            ->filters([
                SelectFilter::make('center_id')->label(__('admin.fields.center'))
                    ->options(fn () => Center::query()->visibleTo(auth()->user())->pluck('name', 'id')),
            ])
            ->recordActions([EditAction::make(), DeleteAction::make()]);
    }

    public static function getPages(): array
    {
        return ['index' => ManageCircles::route('/')];
    }
}
