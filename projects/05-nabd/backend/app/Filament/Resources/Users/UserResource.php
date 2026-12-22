<?php

namespace App\Filament\Resources\Users;

use App\Enums\Role;
use App\Filament\Concerns\LocalizedResource;
use App\Filament\Concerns\ScopesToUser;
use App\Filament\Resources\Users\Pages\ManageUsers;
use App\Models\Hospital;
use App\Models\User;
use App\Support\Phone;
use BackedEnum;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

/** Dashboard accounts (admins and hospital staff). Donors are managed under "Donors". */
class UserResource extends Resource
{
    use LocalizedResource, ScopesToUser;

    protected static ?string $model = User::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedKey;

    protected static ?int $navigationSort = 2;

    protected static function labelKey(): string
    {
        return 'user';
    }

    protected static function groupKey(): string
    {
        return 'system';
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->visibleTo(auth()->user())->role(Role::dashboardRoles());
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('name')->label(__('admin.fields.name'))->required()->maxLength(120),
            TextInput::make('phone')->label(__('admin.fields.phone'))->tel()->required()->regex(Phone::ANY_REGEX)
                ->unique(ignoreRecord: true)->extraInputAttributes(['dir' => 'ltr']),
            Select::make('role')->label(__('admin.fields.role'))->options([
                Role::HospitalStaff->value => Role::HospitalStaff->label(),
                Role::Admin->value => Role::Admin->label(),
            ])->required()->live()
                ->afterStateHydrated(fn (Select $component, ?User $record) => $component->state($record?->getRoleNames()->first() ?? Role::HospitalStaff->value)),
            Select::make('hospital_id')->label(__('admin.fields.hospital'))->options(fn () => Hospital::query()->pluck('name', 'id'))
                ->required(fn (Get $get) => $get('role') === Role::HospitalStaff->value)
                ->visible(fn (Get $get) => $get('role') === Role::HospitalStaff->value),
            TextInput::make('password')->label(__('admin.fields.password'))->password()->revealable()->minLength(8)
                ->required(fn (string $operation) => $operation === 'create')->dehydrated(fn (?string $state) => filled($state)),
            Toggle::make('is_active')->label(__('admin.fields.is_active'))->default(true),
        ])->columns(2);
    }

    public static function table(Table $table): Table
    {
        return static::localizedEmptyState($table)
            ->columns([
                TextColumn::make('name')->label(__('admin.fields.name'))->searchable()->extraAttributes(['class' => 'ui-name']),
                TextColumn::make('phone')->label(__('admin.fields.phone'))->searchable()->extraAttributes(['dir' => 'ltr']),
                TextColumn::make('roles.name')->label(__('admin.fields.role'))->badge()
                    ->formatStateUsing(fn (string $state) => Role::from($state)->label()),
                TextColumn::make('hospital.name')->label(__('admin.fields.hospital'))->placeholder(__('admin.unset')),
                IconColumn::make('is_active')->label(__('admin.fields.is_active'))->boolean(),
            ])
            ->recordActions([
                EditAction::make()->using(fn (User $record, array $data) => static::save($data, $record)),
            ]);
    }

    /**
     * Persist the form (role is not a column; admins have no hospital).
     *
     * @param  array<string, mixed>  $data
     */
    public static function save(array $data, ?User $record = null): User
    {
        $role = $data['role'];
        unset($data['role']);
        abort_unless(in_array($role, Role::dashboardRoles(), true), 403);
        if ($role === Role::Admin->value) {
            $data['hospital_id'] = null;
        }
        $record ??= new User;
        $record->fill($data)->save();
        $record->syncRoles([$role]);

        return $record;
    }

    public static function getPages(): array
    {
        return ['index' => ManageUsers::route('/')];
    }
}
