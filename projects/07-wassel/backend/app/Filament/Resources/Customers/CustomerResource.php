<?php

namespace App\Filament\Resources\Customers;

use App\Filament\Concerns\LocalizedResource;
use App\Filament\Concerns\ScopesToUser;
use App\Filament\Resources\Customers\Pages\ManageCustomers;
use App\Filament\Resources\Customers\RelationManagers\AddressesRelationManager;
use App\Models\Customer;
use App\Support\Phone;
use BackedEnum;
use Filament\Actions\EditAction;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class CustomerResource extends Resource
{
    use LocalizedResource, ScopesToUser;

    protected static ?string $model = Customer::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUsers;

    protected static ?int $navigationSort = 4;

    protected static ?string $recordTitleAttribute = 'name';

    protected static function labelKey(): string
    {
        return 'customer';
    }

    protected static function groupKey(): string
    {
        return 'operations';
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('name')->label(__('admin.fields.name'))->required()->maxLength(120),
            TextInput::make('phone')->label(__('admin.fields.phone'))->tel()->required()->regex(Phone::ANY_REGEX)->unique(ignoreRecord: true)->extraInputAttributes(['dir' => 'ltr']),
        ])->columns(2);
    }

    public static function table(Table $table): Table
    {
        return $table->defaultSort('id', 'desc')
            ->modifyQueryUsing(fn (Builder $query) => $query->withCount(['orders', 'addresses'])->with('addresses.zone'))
            ->columns([
                TextColumn::make('name')->label(__('admin.fields.name'))->searchable()->sortable(),
                TextColumn::make('phone')->label(__('admin.fields.phone'))->searchable(),
                TextColumn::make('top_address')->label(__('admin.fields.saved_address'))
                    ->state(fn (Customer $c) => $c->addresses->first()?->label())->limit(50)->wrap(),
                TextColumn::make('addresses_count')->label(__('admin.fields.addresses_count')),
                TextColumn::make('orders_count')->label(__('admin.fields.orders_count'))->sortable(),
            ])
            ->recordActions([EditAction::make()]);
    }

    public static function getRelations(): array
    {
        return [AddressesRelationManager::class];
    }

    public static function getPages(): array
    {
        return ['index' => ManageCustomers::route('/')];
    }
}
