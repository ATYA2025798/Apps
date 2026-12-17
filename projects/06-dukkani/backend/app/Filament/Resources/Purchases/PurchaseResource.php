<?php

namespace App\Filament\Resources\Purchases;

use App\Filament\Concerns\LocalizedResource;
use App\Filament\Concerns\ScopedToShop;
use App\Filament\Resources\Purchases\Pages\CreatePurchase;
use App\Filament\Resources\Purchases\Pages\ListPurchases;
use App\Filament\Resources\Purchases\Pages\ViewPurchase;
use App\Filament\Support\Fmt;
use App\Models\Product;
use App\Models\Purchase;
use App\Models\PurchaseItem;
use BackedEnum;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

/** Supplier invoices: add stock and update average cost. Recorded once, never edited. */
class PurchaseResource extends Resource
{
    use LocalizedResource, ScopedToShop;

    protected static ?string $model = Purchase::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedInboxArrowDown;

    protected static ?int $navigationSort = 1;

    protected static function labelKey(): string
    {
        return 'purchase';
    }

    protected static function groupKey(): string
    {
        return 'stock';
    }

    public static function form(Schema $schema): Schema
    {
        $shop = fn () => auth()->user()->shop_id;

        return $schema->components([
            Section::make(__('admin.sections.invoice'))->columns(3)->columnSpanFull()->schema([
                Select::make('supplier_id')->label(__('admin.resources.supplier.one'))
                    ->relationship('supplier', 'name', fn (Builder $query) => $query->where('shop_id', $shop()))->searchable()->preload(),
                TextInput::make('reference')->label(__('admin.fields.reference'))->maxLength(60),
                DatePicker::make('purchased_on')->label(__('admin.fields.date'))->default(now('Asia/Gaza')->toDateString())->required(),
                Textarea::make('note')->label(__('admin.fields.notes'))->columnSpanFull(),
            ]),
            Section::make(__('admin.sections.items'))->columnSpanFull()->schema([
                Repeater::make('items')->label(__('admin.sections.items'))->hiddenLabel()->addActionLabel(__('admin.actions.add_item'))->minItems(1)->columns(3)->defaultItems(1)
                    ->schema([
                        Select::make('product_id')->label(__('admin.resources.product.one'))->required()->searchable()
                            ->getSearchResultsUsing(fn (string $search) => Product::query()->where('shop_id', $shop())
                                ->where(fn ($query) => $query->where('name', 'like', "%$search%")->orWhere('barcode', $search))
                                ->limit(30)->pluck('name', 'id'))
                            ->getOptionLabelUsing(fn ($value) => Product::find($value)?->name)
                            ->live()->afterStateUpdated(fn (Set $set, $state) => $set('unit_cost', $state ? number_format((Product::find($state)?->cost_minor ?? 0) / 100, 2, '.', '') : null)),
                        TextInput::make('qty')->label(__('admin.fields.quantity'))->required()->regex('/^\d+(\.\d{1,3})?$/')->extraInputAttributes(['dir' => 'ltr']),
                        TextInput::make('unit_cost')->label(__('admin.fields.unit_cost'))->required()->suffix('₪')->regex('/^\d+(\.\d{1,2})?$/')->extraInputAttributes(['dir' => 'ltr']),
                    ]),
            ]),
        ]);
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema->components([
            Section::make(__('admin.sections.invoice'))->columns(4)->columnSpanFull()->schema([
                TextEntry::make('purchased_on')->label(__('admin.fields.date'))->date('Y-m-d'),
                TextEntry::make('supplier.name')->label(__('admin.resources.supplier.one'))->placeholder('-'),
                TextEntry::make('reference')->label(__('admin.fields.reference'))->placeholder('-'),
                TextEntry::make('total_minor')->label(__('admin.fields.total'))->formatStateUsing(fn ($state) => Fmt::money($state)),
                TextEntry::make('note')->label(__('admin.fields.notes'))->placeholder('-')->columnSpanFull(),
            ]),
            RepeatableEntry::make('items')->label(__('admin.sections.items'))->columns(4)->columnSpanFull()->schema([
                TextEntry::make('product.name')->label(__('admin.resources.product.one')),
                TextEntry::make('qty_milli')->label(__('admin.fields.quantity'))->formatStateUsing(fn (PurchaseItem $record) => Fmt::qty($record->qty_milli)),
                TextEntry::make('unit_cost_minor')->label(__('admin.fields.unit_cost'))->formatStateUsing(fn ($state) => Fmt::money($state)),
                TextEntry::make('line_total_minor')->label(__('admin.fields.total'))->formatStateUsing(fn ($state) => Fmt::money($state)),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table->defaultSort('purchased_on', 'desc')
            ->columns([
                TextColumn::make('purchased_on')->label(__('admin.fields.date'))->date('Y-m-d')->sortable(),
                TextColumn::make('supplier.name')->label(__('admin.resources.supplier.one'))->placeholder('-')->searchable(),
                TextColumn::make('reference')->label(__('admin.fields.reference'))->searchable(),
                TextColumn::make('items_count')->label(__('admin.sections.items'))->counts('items'),
                TextColumn::make('total_minor')->label(__('admin.fields.total'))->formatStateUsing(fn ($state) => Fmt::money($state))->sortable(),
            ])
            ->filters([
                SelectFilter::make('supplier_id')->label(__('admin.resources.supplier.one'))
                    ->relationship('supplier', 'name', fn (Builder $query) => $query->where('shop_id', auth()->user()->shop_id)),
            ])
            ->recordActions([ViewAction::make()]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListPurchases::route('/'),
            'create' => CreatePurchase::route('/create'),
            'view' => ViewPurchase::route('/{record}'),
        ];
    }
}
