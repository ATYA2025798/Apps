<?php

namespace App\Filament\Resources\Customers;

use App\Filament\Concerns\LocalizedResource;
use App\Filament\Resources\Customers\Pages\ManageCustomers;
use App\Filament\Resources\Tickets\TicketResource;
use App\Models\Customer;
use App\Support\Phone;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class CustomerResource extends Resource
{
    use LocalizedResource;

    protected static ?string $model = Customer::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUsers;

    protected static ?int $navigationSort = 1;

    protected static ?string $recordTitleAttribute = 'name';

    protected static function labelKey(): string
    {
        return 'customer';
    }

    protected static function groupKey(): string
    {
        return 'people';
    }

    public static function getGloballySearchableAttributes(): array
    {
        return ['name', 'phone'];
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('name')->label(__('admin.fields.name'))->required()->maxLength(120),
            TextInput::make('phone')->label(__('admin.fields.phone'))->tel()->required()->regex(Phone::ANY_REGEX)
                ->unique(ignoreRecord: true)->extraInputAttributes(['dir' => 'ltr']),
            Textarea::make('notes')->label(__('admin.fields.notes'))->maxLength(500)->columnSpanFull(),
        ])->columns(2);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('name')->label(__('admin.fields.name'))->searchable()->sortable(),
                TextColumn::make('phone')->label(__('admin.fields.phone'))->searchable()->extraAttributes(['dir' => 'ltr']),
                TextColumn::make('devices_count')->counts('devices')->label(__('admin.fields.devices_count'))->sortable(),
                TextColumn::make('tickets_count')->counts('tickets')->label(__('admin.fields.tickets_count'))->sortable(),
                TextColumn::make('tickets_max_created_at')->max('tickets', 'created_at')->label(__('admin.fields.updated_at'))->since()->sortable(),
            ])
            ->recordActions([
                Action::make('tickets')->label(__('admin.resources.ticket.many'))->icon(Heroicon::OutlinedWrenchScrewdriver)->color('gray')
                    ->url(fn (Customer $record) => TicketResource::getUrl('index', ['tableSearch' => $record->phone, 'tableFilters' => ['open' => ['isActive' => false]]])),
                EditAction::make(),
                DeleteAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return ['index' => ManageCustomers::route('/')];
    }
}
