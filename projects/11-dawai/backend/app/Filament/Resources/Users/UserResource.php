<?php

namespace App\Filament\Resources\Users;

use App\Enums\Role;
use App\Filament\Concerns\LocalizedResource;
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
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

/** Admin: every account. Pharmacy owner: the pharmacists of their own pharmacy only. */
class UserResource extends Resource
{
    use LocalizedResource;

    protected static ?string $model = User::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUsers;

    protected static ?int $navigationSort = 3;

    protected static ?string $recordTitleAttribute = 'name';

    protected static function labelKey(): string
    {
        return 'user';
    }

    protected static function groupKey(): string
    {
        return 'network';
    }

    public static function getEloquentQuery(): Builder
    {
        $me = auth()->user();
        $query = parent::getEloquentQuery()->with(['roles', 'pharmacy']);
        if ($me?->isAdmin()) {
            return $query;
        }

        return $query->where('pharmacy_id', $me?->pharmacy_id ?? 0)->role(Role::Pharmacist->value);
    }

    public static function form(Schema $schema): Schema
    {
        $admin = (bool) auth()->user()?->isAdmin();

        return $schema->components([
            TextInput::make('name')->label(__('admin.fields.name'))->required()->maxLength(100),
            TextInput::make('phone')->label(__('admin.fields.phone'))->required()->maxLength(20)->unique(ignoreRecord: true)
                ->rule(fn () => function ($attr, $value, $fail) {
                    if (! Phone::isLocal((string) $value) && ! Phone::isInternational((string) $value)) {
                        $fail(__('dawai.errors.phone_format'));
                    }
                })->extraInputAttributes(['dir' => 'ltr']),
            Select::make('role')->label(__('admin.fields.role'))->required()->live()
                ->options($admin ? Role::options() : [Role::Pharmacist->value => Role::Pharmacist->label()])
                ->default(Role::Pharmacist->value)
                ->afterStateHydrated(fn (Select $c, ?User $record) => $record ? $c->state($record->roleEnum()?->value) : null)
                ->disabled(! $admin),
            Select::make('pharmacy_id')->label(__('admin.resources.pharmacy.one'))->relationship('pharmacy', 'name')->visible($admin)
                ->required(fn (Get $get) => in_array($get('role'), [Role::PharmacyOwner->value, Role::Pharmacist->value], true)),
            TextInput::make('password')->label(__('admin.fields.password'))->password()->revealable()->minLength(8)
                ->required(fn (string $operation) => $operation === 'create')
                ->dehydrated(fn ($state) => filled($state)),
            Toggle::make('is_active')->label(__('admin.fields.is_active'))->default(true)->inline(false),
        ])->columns(2);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('name')
            ->columns([
                TextColumn::make('name')->label(__('admin.fields.name'))->searchable()->sortable(),
                TextColumn::make('phone')->label(__('admin.fields.phone'))->searchable(),
                TextColumn::make('role')->label(__('admin.fields.role'))->badge()->state(fn (User $r) => $r->roleEnum()),
                TextColumn::make('pharmacy.name')->label(__('admin.resources.pharmacy.one'))->placeholder('-'),
                IconColumn::make('is_active')->label(__('admin.fields.is_active'))->state(fn ($record) => $record->is_active ?: null)->icon(Heroicon::Check)->color('gray'),
            ])
            ->filters([
                SelectFilter::make('role')->label(__('admin.fields.role'))->options(Role::options())
                    ->query(fn (Builder $query, array $data) => $data['value'] ? $query->role($data['value']) : $query)
                    ->visible((bool) auth()->user()?->isAdmin()),
                SelectFilter::make('pharmacy_id')->label(__('admin.resources.pharmacy.one'))->relationship('pharmacy', 'name')
                    ->visible((bool) auth()->user()?->isAdmin()),
            ])
            ->recordActions([EditAction::make()->using(fn (User $record, array $data) => self::save($data, $record)), DeleteAction::make()]);
    }

    /** Create or update an account; the role is applied with spatie/permission, never trusted from an owner's form. */
    public static function save(array $data, ?User $record = null): User
    {
        $me = auth()->user();
        $role = $me->isAdmin() ? ($data['role'] ?? $record?->roleEnum()?->value ?? Role::Pharmacist->value) : Role::Pharmacist->value;
        unset($data['role']);
        if (! $me->isAdmin()) {
            $data['pharmacy_id'] = $me->pharmacy_id;
        }
        if (! in_array($role, [Role::PharmacyOwner->value, Role::Pharmacist->value], true)) {
            $data['pharmacy_id'] = null;
        }
        $user = $record ? tap($record)->update($data) : User::query()->create($data);
        $user->syncRoles([$role]);

        return $user;
    }

    public static function getPages(): array
    {
        return ['index' => ManageUsers::route('/')];
    }
}
