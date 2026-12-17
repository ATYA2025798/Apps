<?php

namespace App\Filament\Resources\Users;

use App\Enums\Role;
use App\Filament\Concerns\LocalizedResource;
use App\Filament\Concerns\ScopesToUser;
use App\Filament\Resources\Users\Pages\ManageUsers;
use App\Models\Merchant;
use App\Models\User;
use App\Support\Phone;
use BackedEnum;
use Filament\Actions\DeleteAction;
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
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/** Dashboard logins: admins, dispatchers and merchant portal users (driver logins are managed from Drivers). */
class UserResource extends Resource
{
    use LocalizedResource, ScopesToUser;

    protected static ?string $model = User::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedIdentification;

    protected static ?int $navigationSort = 40;

    protected static ?string $recordTitleAttribute = 'name';

    protected static function labelKey(): string
    {
        return 'user';
    }

    protected static function groupKey(): string
    {
        return 'setup';
    }

    /** @return array<string, string> */
    public static function assignableRoles(): array
    {
        return collect([Role::Admin, Role::Dispatcher, Role::Merchant])->mapWithKeys(fn (Role $r) => [$r->value => $r->label()])->all();
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('name')->label(__('admin.fields.name'))->required()->maxLength(255),
            TextInput::make('phone')->label(__('admin.fields.phone'))->tel()->required()->unique(ignoreRecord: true)
                ->regex(Phone::ANY_REGEX)->extraInputAttributes(['dir' => 'ltr']),
            Select::make('role')->label(__('admin.fields.roles'))->options(fn () => static::assignableRoles())->required()->live()
                ->afterStateHydrated(fn (Select $component, ?Model $record) => $component->state($record?->getRoleNames()->first())),
            Select::make('merchant_id')->label(__('admin.fields.merchant'))
                ->options(fn () => Merchant::query()->orderBy('name')->pluck('name', 'id'))
                ->visible(fn (Get $get) => $get('role') === Role::Merchant->value)->required(fn (Get $get) => $get('role') === Role::Merchant->value),
            TextInput::make('email')->label(__('admin.fields.email'))->email()->unique(ignoreRecord: true),
            TextInput::make('password')->label(__('admin.fields.password'))->password()->revealable()
                ->required(fn (string $operation) => $operation === 'create')->minLength(8)
                ->helperText(fn (string $operation) => $operation === 'edit' ? __('admin.fields.password_help') : null)
                ->dehydrated(fn (?string $state) => filled($state)),
            Toggle::make('is_active')->label(__('admin.fields.is_active'))->default(true),
        ])->columns(2);
    }

    /** Persist the form (role is not a column; only merchant users keep a merchant link). */
    public static function save(array $data, ?User $record = null): User
    {
        $role = $data['role'];
        unset($data['role']);
        abort_unless(array_key_exists($role, static::assignableRoles()), 403);
        $data['merchant_id'] = $role === Role::Merchant->value ? ($data['merchant_id'] ?? null) : null;
        $record ??= new User;
        $record->fill($data)->save();
        $record->syncRoles([$role]);

        return $record;
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->whereDoesntHave('roles', fn ($r) => $r->where('name', Role::Driver->value)))
            ->columns([
                TextColumn::make('name')->label(__('admin.fields.name'))->searchable()->sortable(),
                TextColumn::make('phone')->label(__('admin.fields.phone'))->searchable(),
                TextColumn::make('roles.name')->label(__('admin.fields.roles'))->badge()
                    ->formatStateUsing(fn (string $state) => Role::tryFrom($state)?->label() ?? $state)
                    ->color(fn (string $state) => Role::tryFrom($state)?->color() ?? 'gray'),
                TextColumn::make('merchant.name')->label(__('admin.fields.merchant'))->placeholder('—')->toggleable(),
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
