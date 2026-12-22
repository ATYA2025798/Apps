<?php

namespace App\Filament\Resources\Doctors;

use App\Enums\Role;
use App\Filament\Concerns\LocalizedResource;
use App\Filament\Concerns\ScopesToUser;
use App\Filament\Resources\Doctors\Pages\CreateDoctor;
use App\Filament\Resources\Doctors\Pages\EditDoctor;
use App\Filament\Resources\Doctors\Pages\ListDoctors;
use App\Filament\Resources\Doctors\Pages\ViewDoctor;
use App\Filament\Resources\Doctors\RelationManagers\ExceptionsRelationManager;
use App\Filament\Resources\Doctors\RelationManagers\SchedulesRelationManager;
use App\Models\Doctor;
use App\Models\User;
use BackedEnum;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class DoctorResource extends Resource
{
    use LocalizedResource, ScopesToUser;

    protected static ?string $model = Doctor::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUserGroup;

    protected static ?int $navigationSort = 1;

    protected static ?string $recordTitleAttribute = 'name';

    protected static function labelKey(): string
    {
        return 'doctor';
    }

    protected static function groupKey(): string
    {
        return 'clinic';
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('name')->label(__('admin.fields.name'))->required()->maxLength(255),
            TextInput::make('specialty')->label(__('admin.fields.specialty'))->maxLength(255),
            TextInput::make('fee')->label(__('admin.fields.fee'))->numeric()->minValue(0)->suffix('₪')->required()
                ->formatStateUsing(fn ($state) => $state !== null ? $state / 100 : null)
                ->dehydrateStateUsing(fn ($state) => (int) round(((float) $state) * 100)),
            Select::make('currency')->label(__('admin.fields.currency'))->options(['ILS' => 'ILS', 'USD' => 'USD', 'JOD' => 'JOD'])->default('ILS')->required(),
            TextInput::make('room')->label(__('admin.fields.room'))->maxLength(30),
            Select::make('user_id')->label(__('admin.fields.user'))->searchable()
                ->options(fn () => User::query()->where('clinic_id', auth()->user()->clinic_id)->role(Role::Doctor->value)->pluck('name', 'id'))
                ->unique(ignoreRecord: true),
            Toggle::make('is_active')->label(__('admin.fields.is_active'))->default(true),
        ])->columns(2);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')->label(__('admin.fields.name'))->searchable()->sortable()->extraAttributes(['class' => 'ui-name']),
                TextColumn::make('specialty')->label(__('admin.fields.specialty')),
                TextColumn::make('fee')->label(__('admin.fields.fee'))->state(fn (Doctor $d) => $d->feeLabel()),
                TextColumn::make('room')->label(__('admin.fields.room')),
                TextColumn::make('schedules_count')->counts('schedules')->label(__('admin.resources.schedule.many')),
                TextColumn::make('user.phone')->label(__('admin.fields.user'))->toggleable(),
                IconColumn::make('is_active')->label(__('admin.fields.is_active'))->boolean(),
            ])
            ->recordActions([
                // Reception may not edit a doctor but manages his days off / delays from the view page.
                ViewAction::make()->visible(fn (Doctor $record) => ! auth()->user()->can('update', $record)),
                EditAction::make(),
            ]);
    }

    public static function getRelations(): array
    {
        return [SchedulesRelationManager::class, ExceptionsRelationManager::class];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListDoctors::route('/'),
            'create' => CreateDoctor::route('/create'),
            'view' => ViewDoctor::route('/{record}'),
            'edit' => EditDoctor::route('/{record}/edit'),
        ];
    }
}
