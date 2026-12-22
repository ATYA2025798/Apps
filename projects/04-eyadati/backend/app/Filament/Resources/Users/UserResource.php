<?php

namespace App\Filament\Resources\Users;

use App\Enums\Role;
use App\Filament\Concerns\LocalizedResource;
use App\Filament\Concerns\ScopesToUser;
use App\Filament\Resources\Users\Pages\ManageUsers;
use App\Models\User;
use App\Support\Phone;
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
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/** Clinic staff and doctors' logins (patients sign up themselves in the app by OTP). */
class UserResource extends Resource
{
    use LocalizedResource, ScopesToUser;

    protected static ?string $model = User::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedIdentification;

    protected static ?int $navigationSort = 8;

    protected static ?string $recordTitleAttribute = 'name';

    protected static function labelKey(): string
    {
        return 'user';
    }

    protected static function groupKey(): string
    {
        return 'clinic';
    }

    /** @return array<string, string> */
    public static function assignableRoles(): array
    {
        return collect([Role::ClinicAdmin, Role::Receptionist, Role::Doctor])->mapWithKeys(fn (Role $r) => [$r->value => $r->label()])->all();
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('name')->label(__('admin.fields.name'))->required()->maxLength(255),
            TextInput::make('phone')->label(__('admin.fields.phone'))->tel()->required()->unique(ignoreRecord: true)
                ->regex(Phone::ANY_REGEX)->extraInputAttributes(['dir' => 'ltr']),
            Select::make('role')->label(__('admin.fields.roles'))->options(fn () => static::assignableRoles())->required()
                ->afterStateHydrated(fn (Select $component, ?Model $record) => $component->state($record?->getRoleNames()->first())),
            TextInput::make('email')->label(__('admin.fields.email'))->email()->unique(ignoreRecord: true),
            TextInput::make('password')->label(__('admin.fields.password'))->password()->revealable()
                ->required(fn (string $operation) => $operation === 'create')->minLength(8)
                ->helperText(fn (string $operation) => $operation === 'edit' ? __('admin.fields.password_help') : null)
                ->dehydrated(fn (?string $state) => filled($state)),
            Toggle::make('is_active')->label(__('admin.fields.is_active'))->default(true),
        ])->columns(2);
    }

    /** Persist the form (role is not a column; clinic is always the admin's own). */
    public static function save(array $data, ?User $record = null): User
    {
        $role = $data['role'];
        unset($data['role']);
        abort_unless(array_key_exists($role, static::assignableRoles()), 403);
        $data['clinic_id'] = auth()->user()->clinic_id;
        $record ??= new User;
        $record->fill($data)->save();
        $record->syncRoles([$role]);

        return $record;
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')->label(__('admin.fields.name'))->searchable()->sortable()->extraAttributes(['class' => 'ui-name']),
                TextColumn::make('phone')->label(__('admin.fields.phone'))->searchable(),
                TextColumn::make('roles.name')->label(__('admin.fields.roles'))->badge()
                    ->formatStateUsing(fn (string $state) => Role::tryFrom($state)?->label() ?? $state)
                    ->color(fn (string $state) => Role::tryFrom($state)?->color() ?? 'gray'),
                TextColumn::make('doctor.name')->label(__('admin.fields.doctor_profile'))->toggleable(),
                IconColumn::make('is_active')->label(__('admin.fields.is_active'))->boolean(),
            ])
            ->filters([
                SelectFilter::make('role')->label(__('admin.fields.roles'))->options(fn () => static::assignableRoles())
                    ->query(fn (Builder $query, array $data) => $data['value'] ? $query->role($data['value']) : $query),
            ])
            ->recordActions([
                EditAction::make()->using(fn (User $record, array $data) => static::save($data, $record)),
                DeleteAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return ['index' => ManageUsers::route('/')];
    }
}
