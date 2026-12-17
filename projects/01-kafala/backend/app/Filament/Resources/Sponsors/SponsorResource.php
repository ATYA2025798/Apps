<?php

namespace App\Filament\Resources\Sponsors;

use App\Enums\ContactMethod;
use App\Enums\Currency;
use App\Enums\Role;
use App\Filament\Concerns\LocalizedResource;
use App\Filament\Resources\Sponsors\Pages\ManageSponsors;
use App\Models\Sponsor;
use App\Models\User;
use App\Support\Phone;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Support\Str;

class SponsorResource extends Resource
{
    use LocalizedResource;

    protected static ?string $model = Sponsor::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedHeart;

    protected static ?int $navigationSort = 1;

    protected static ?string $recordTitleAttribute = 'name';

    protected static function labelKey(): string
    {
        return 'sponsor';
    }

    protected static function groupKey(): string
    {
        return 'sponsorships';
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('name')->label(__('admin.fields.name'))->required()->maxLength(255),
            TextInput::make('country')->label(__('admin.fields.country'))->required()->length(2)
                ->placeholder('SA')->helperText('ISO 3166-1 alpha-2')->extraInputAttributes(['dir' => 'ltr', 'style' => 'text-transform:uppercase']),
            TextInput::make('phone')->label(__('admin.fields.phone'))->tel()->required()
                ->regex(Phone::INTERNATIONAL_REGEX)->placeholder('+9665XXXXXXXX')->extraInputAttributes(['dir' => 'ltr']),
            TextInput::make('email')->label(__('admin.fields.email'))->email(),
            Select::make('preferred_currency')->label(__('admin.fields.preferred_currency'))->options(Currency::class)->default(Currency::USD)->required(),
            Select::make('contact_method')->label(__('admin.fields.contact_method'))->options(ContactMethod::class)->default(ContactMethod::Whatsapp)->required(),
            Textarea::make('notes')->label(__('admin.fields.notes'))->columnSpanFull(),
        ])->columns(2);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->emptyStateHeading(static::getEmptyStateHeading())->emptyStateDescription(null)
            ->columns([
                TextColumn::make('name')->label(__('admin.fields.name'))->searchable()->sortable(),
                TextColumn::make('country')->label(__('admin.fields.country'))->sortable(),
                TextColumn::make('phone')->label(__('admin.fields.phone'))->searchable()->copyable(),
                TextColumn::make('preferred_currency')->label(__('admin.fields.preferred_currency'))->badge(),
                TextColumn::make('contact_method')->label(__('admin.fields.contact_method'))->badge(),
                TextColumn::make('sponsorships_count')->counts('sponsorships')->label(__('admin.resources.sponsorship.many')),
                IconColumn::make('user_id')->label(__('admin.fields.has_login'))->boolean()
                    ->getStateUsing(fn (Sponsor $record) => $record->user_id !== null),
            ])
            ->filters([
                SelectFilter::make('country')->label(__('admin.fields.country'))
                    ->options(fn () => Sponsor::query()->distinct()->orderBy('country')->pluck('country', 'country')->all()),
                SelectFilter::make('preferred_currency')->label(__('admin.fields.preferred_currency'))->options(Currency::class),
            ])
            ->recordActions([
                static::createLoginAction(),
                EditAction::make(),
                DeleteAction::make(),
            ]);
    }

    /** Creates a mobile-app login (role sponsor) using the sponsor's phone and a random temporary password. */
    public static function createLoginAction(): Action
    {
        return Action::make('createLogin')
            ->label(__('admin.actions.create_login'))
            ->icon(Heroicon::OutlinedKey)
            ->visible(fn (Sponsor $record) => $record->user_id === null)
            ->requiresConfirmation()
            ->action(function (Sponsor $record) {
                $password = Str::password(10, symbols: false);
                $user = User::query()->firstOrCreate(['phone' => $record->phone], [
                    'name' => $record->name,
                    'email' => $record->email,
                    'password' => $password,
                ]);
                $user->assignRole(Role::Sponsor->value);
                $record->update(['user_id' => $user->id]);
                Notification::make()->title(__('admin.messages.login_created', ['password' => $password]))
                    ->success()->persistent()->send();
            });
    }

    public static function getPages(): array
    {
        return ['index' => ManageSponsors::route('/')];
    }
}
