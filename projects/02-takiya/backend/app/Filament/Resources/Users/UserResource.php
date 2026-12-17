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
use Illuminate\Database\Eloquent\Builder;

class UserResource extends Resource
{
    use LocalizedResource;

    protected static ?string $model = User::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUsers;

    protected static ?int $navigationSort = 1;

    protected static ?string $recordTitleAttribute = 'name';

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
            TextInput::make('name')->label(__('admin.fields.name'))->required()->maxLength(255),
            TextInput::make('phone')->label(__('admin.fields.phone'))->tel()->required()->unique(ignoreRecord: true)
                ->regex('/^(05\d{8}|\+[1-9]\d{7,14})$/')->extraInputAttributes(['dir' => 'ltr']),
            TextInput::make('email')->label(__('admin.fields.email'))->email()->unique(ignoreRecord: true),
            TextInput::make('password')->label(__('admin.fields.password'))->password()->revealable()
                ->required(fn (string $operation) => $operation === 'create')->minLength(8)
                ->dehydrated(fn (?string $state) => filled($state)),
            Select::make('roles')->label(__('admin.fields.roles'))->relationship('roles', 'name')->multiple()->preload()
                ->getOptionLabelFromRecordUsing(fn ($record) => Role::from($record->name)->label())->required(),
            Select::make('points')->label(__('admin.fields.points'))->relationship('points', 'name')->multiple()->preload()
                ->helperText(__('admin.fields.points_help')),
            Toggle::make('is_active')->label(__('admin.fields.is_active'))->default(true),
        ])->columns(2);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')->label(__('admin.fields.name'))->searchable(),
                TextColumn::make('phone')->label(__('admin.fields.phone'))->searchable(),
                TextColumn::make('roles.name')->label(__('admin.fields.roles'))->badge()
                    ->formatStateUsing(fn (string $state) => Role::tryFrom($state)?->label() ?? $state)
                    ->color(fn (string $state) => Role::tryFrom($state)?->color() ?? 'gray'),
                TextColumn::make('points.name')->label(__('admin.fields.points'))->badge()->color('gray'),
                IconColumn::make('is_active')->label(__('admin.fields.is_active'))->boolean(),
            ])
            ->filters([
                SelectFilter::make('role')->label(__('admin.fields.roles'))->options(Role::class)
                    ->query(fn (Builder $q, array $data) => $data['value'] ? $q->role($data['value']) : $q),
            ])
            ->recordActions([EditAction::make(), DeleteAction::make()]);
    }

    public static function getPages(): array
    {
        return ['index' => ManageUsers::route('/')];
    }
}
