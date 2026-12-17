<?php

namespace App\Filament\Resources\Users;

use App\Enums\Role;
use App\Filament\Concerns\LocalizedResource;
use App\Filament\Resources\Users\Pages\ManageUsers;
use App\Models\User;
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
use Illuminate\Support\Facades\Hash;

/** Accounts: owner, accountant, collectors, subscribers (a subscriber login is linked from the subscriber page). */
class UserResource extends Resource
{
    use LocalizedResource;

    protected static ?string $model = User::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUsers;

    protected static ?int $navigationSort = 1;

    protected static function labelKey(): string
    {
        return 'user';
    }

    protected static function groupKey(): string
    {
        return 'settings';
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('name')->label(__('admin.fields.name'))->required()->maxLength(120),
            TextInput::make('phone')->label(__('admin.fields.phone'))->required()->unique(ignoreRecord: true)
                ->regex('/^(05\d{8}|\+[1-9]\d{7,14})$/')->extraInputAttributes(['dir' => 'ltr']),
            Select::make('role')->label(__('admin.fields.role'))->options(Role::class)->required()
                ->afterStateHydrated(fn ($component, ?User $record) => $record ? $component->state($record->roleEnum()?->value) : null),
            TextInput::make('password')->label(__('admin.fields.password'))->password()->revealable()->minLength(8)
                ->required(fn (string $operation) => $operation === 'create')
                ->dehydrateStateUsing(fn ($state) => filled($state) ? Hash::make($state) : null)->dehydrated(fn ($state) => filled($state)),
            Select::make('locale')->label(__('admin.fields.locale'))->options(['ar' => 'العربية', 'en' => 'English'])->default('ar')->required(),
            Toggle::make('is_active')->label(__('admin.fields.is_active'))->default(true),
        ])->columns(2);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn ($query) => $query->with('roles'))
            ->columns([
                TextColumn::make('name')->label(__('admin.fields.name'))->searchable(),
                TextColumn::make('phone')->label(__('admin.fields.phone'))->searchable(),
                TextColumn::make('role')->label(__('admin.fields.role'))->badge()->state(fn (User $record) => $record->roleEnum()),
                IconColumn::make('is_active')->label(__('admin.fields.is_active'))->boolean(),
                TextColumn::make('created_at')->label(__('admin.fields.created_at'))->date('Y-m-d')->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('role')->label(__('admin.fields.role'))->options(Role::class)
                    ->query(fn ($query, array $data) => filled($data['value']) ? $query->role($data['value']) : $query),
            ])
            ->recordActions([
                EditAction::make()->using(fn (User $record, array $data) => self::save($data, $record)),
                DeleteAction::make(),
            ]);
    }

    /** Create or update a user and sync the single role from the form. */
    public static function save(array $data, ?User $user = null): User
    {
        $role = $data['role'] instanceof Role ? $data['role']->value : $data['role'];
        unset($data['role']);
        $user ??= new User;
        $user->fill($data)->save();
        $user->syncRoles([$role]);

        return $user;
    }

    public static function getPages(): array
    {
        return ['index' => ManageUsers::route('/')];
    }
}
