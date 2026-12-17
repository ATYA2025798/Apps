<?php

namespace App\Filament\Resources\Suppliers;

use App\Filament\Concerns\LocalizedResource;
use App\Filament\Concerns\ScopedToShop;
use App\Filament\Resources\Suppliers\Pages\ManageSuppliers;
use App\Filament\Support\Fmt;
use App\Models\Supplier;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class SupplierResource extends Resource
{
    use LocalizedResource, ScopedToShop;

    protected static ?string $model = Supplier::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedTruck;

    protected static ?int $navigationSort = 2;

    protected static function labelKey(): string
    {
        return 'supplier';
    }

    protected static function groupKey(): string
    {
        return 'stock';
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('name')->label(__('admin.fields.name'))->required()->maxLength(150),
            TextInput::make('phone')->label(__('admin.fields.phone'))->tel()->regex('/^(05\d{8}|\+[1-9]\d{7,14})$/')->extraInputAttributes(['dir' => 'ltr']),
            Textarea::make('notes')->label(__('admin.fields.notes'))->columnSpanFull(),
        ])->columns(2);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')->label(__('admin.fields.name'))->searchable(),
                TextColumn::make('phone')->label(__('admin.fields.phone'))->searchable(),
                TextColumn::make('purchases_count')->label(__('admin.resources.purchase.many'))->counts('purchases'),
                TextColumn::make('purchases_sum_total_minor')->label(__('admin.fields.total'))->sum('purchases', 'total_minor')
                    ->formatStateUsing(fn ($state) => Fmt::money((int) $state)),
            ])
            ->recordActions([EditAction::make(), DeleteAction::make()]);
    }

    public static function getPages(): array
    {
        return ['index' => ManageSuppliers::route('/')];
    }
}
