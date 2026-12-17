<?php

namespace App\Filament\Resources\Users;

use App\Enums\Role;
use App\Filament\Concerns\LocalizedResource;
use App\Filament\Resources\Users\Pages\ManageUsers;
use App\Models\User;
use App\Support\Phone;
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
use Illuminate\Database\Eloquent\Builder;

class UserResource extends Resource
{
    use LocalizedResource;

    protected static ?string $model = User::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedKey;

    protected static ?int $navigationSort = 9;

    protected static function labelKey(): string
    {
        return 'user';
    }

    protected static function groupKey(): string
    {
        return 'academy';
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('name')->label(__('admin.fields.name'))->required()->maxLength(255),
            TextInput::make('phone')->label(__('admin.fields.phone'))->tel()->required()->regex(Phone::ANY_REGEX)->unique(ignoreRecord: true)->extraInputAttributes(['dir' => 'ltr']),
            TextInput::make('email')->label(__('admin.fields.email'))->email()->unique(ignoreRecord: true),
            Select::make('role')->label(__('admin.fields.roles'))->options(Role::class)->required()
                ->afterStateHydrated(fn (Select $c, ?User $record) => $c->state($record?->primaryRole()?->value))
                ->dehydrated(false)->saveRelationshipsUsing(fn (User $record, $state) => $record->syncRoles([$state])),
            TextInput::make('password')->label(__('admin.fields.password'))->password()->revealable()->minLength(8)
                ->required(fn (string $operation) => $operation === 'create')->helperText(__('admin.fields.password_help'))
                ->dehydrated(fn ($state) => filled($state)),
            Toggle::make('is_active')->label(__('admin.fields.is_active'))->default(true),
        ])->columns(2);
    }

    public static function createUser(array $data): User
    {
        $role = $data['role'] ?? null;
        unset($data['role']);
        $user = User::create($data);
        if ($role) {
            $user->syncRoles([$role instanceof Role ? $role->value : $role]);
        }

        return $user;
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->with('roles'))
            ->columns([
                TextColumn::make('name')->label(__('admin.fields.name'))->searchable(),
                TextColumn::make('phone')->label(__('admin.fields.phone'))->searchable(),
                TextColumn::make('role')->label(__('admin.fields.roles'))->badge()->state(fn (User $u) => $u->primaryRole()),
                IconColumn::make('is_active')->label(__('admin.fields.is_active'))->boolean(),
            ])
            ->filters([
                SelectFilter::make('role')->label(__('admin.fields.roles'))->options(Role::class)
                    ->query(fn (Builder $query, array $data) => $data['value'] ? $query->role($data['value']) : $query),
            ])
            ->recordActions([EditAction::make()]);
    }

    public static function getPages(): array
    {
        return ['index' => ManageUsers::route('/')];
    }
}
