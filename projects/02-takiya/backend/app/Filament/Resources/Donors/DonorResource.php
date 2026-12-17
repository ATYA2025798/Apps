<?php

namespace App\Filament\Resources\Donors;

use App\Enums\Role;
use App\Filament\Concerns\LocalizedResource;
use App\Filament\Resources\Donors\Pages\ManageDonors;
use App\Filament\Support\Fmt;
use App\Models\Donor;
use App\Models\User;
use App\Support\Phone;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Support\Str;

class DonorResource extends Resource
{
    use LocalizedResource;

    protected static ?string $model = Donor::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedHeart;

    protected static ?int $navigationSort = 1;

    protected static ?string $recordTitleAttribute = 'name';

    protected static function labelKey(): string
    {
        return 'donor';
    }

    protected static function groupKey(): string
    {
        return 'donors';
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('name')->label(__('admin.fields.name'))->required()->maxLength(255),
            TextInput::make('country')->label(__('admin.fields.country'))->length(2)->placeholder('PS')
                ->helperText('ISO 3166-1 alpha-2')->extraInputAttributes(['dir' => 'ltr', 'style' => 'text-transform:uppercase'])
                ->dehydrateStateUsing(fn (?string $state) => $state ? strtoupper($state) : null),
            TextInput::make('phone')->label(__('admin.fields.phone'))->tel()
                ->regex('/^(05\d{8}|\+[1-9]\d{7,14})$/')->extraInputAttributes(['dir' => 'ltr']),
            TextInput::make('email')->label(__('admin.fields.email'))->email(),
            Textarea::make('notes')->label(__('admin.fields.notes'))->columnSpanFull(),
        ])->columns(2);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')->label(__('admin.fields.name'))->searchable()->sortable(),
                TextColumn::make('country')->label(__('admin.fields.country')),
                TextColumn::make('phone')->label(__('admin.fields.phone'))->searchable(),
                TextColumn::make('donations_count')->counts('donations')->label(__('admin.resources.donation.many'))->sortable(),
                TextColumn::make('cash_total')->label(__('admin.fields.cash_total'))
                    ->state(fn (Donor $record) => Fmt::money((int) $record->donations()->sum('amount_ils_minor'), 'ILS')),
                IconColumn::make('user_id')->label(__('admin.fields.has_login'))->boolean()
                    ->getStateUsing(fn (Donor $record) => $record->user_id !== null),
            ])
            ->recordActions([static::createLoginAction(), EditAction::make(), DeleteAction::make()]);
    }

    /** Mobile-app login (role donor) with the donor's phone and a random temporary password. */
    public static function createLoginAction(): Action
    {
        return Action::make('createLogin')->label(__('admin.actions.create_login'))->icon(Heroicon::OutlinedKey)
            ->visible(fn (Donor $record) => $record->user_id === null && filled($record->phone))
            ->requiresConfirmation()
            ->action(function (Donor $record) {
                $password = Str::password(10, symbols: false);
                $user = User::query()->firstOrCreate(['phone' => $record->phone], [
                    'name' => $record->name, 'email' => $record->email, 'password' => $password,
                ]);
                $user->assignRole(Role::Donor->value);
                $record->update(['user_id' => $user->id]);
                Notification::make()->title(__('admin.messages.login_created', ['password' => $password]))->success()->persistent()->send();
            });
    }

    public static function getPages(): array
    {
        return ['index' => ManageDonors::route('/')];
    }
}
