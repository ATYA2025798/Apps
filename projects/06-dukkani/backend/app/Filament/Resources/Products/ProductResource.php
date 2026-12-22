<?php

namespace App\Filament\Resources\Products;

use App\Actions\Stock\AdjustStock;
use App\Enums\StockReason;
use App\Enums\Unit;
use App\Exceptions\BusinessRuleException;
use App\Filament\Concerns\LocalizedResource;
use App\Filament\Concerns\ScopedToShop;
use App\Filament\Resources\Products\Pages\ManageProducts;
use App\Filament\Support\Fmt;
use App\Models\Product;
use App\Support\Ean13;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\BulkAction;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Validation\Rules\Unique;

class ProductResource extends Resource
{
    use LocalizedResource, ScopedToShop;

    protected static ?string $model = Product::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCube;

    protected static ?int $navigationSort = 1;

    protected static ?string $recordTitleAttribute = 'name';

    protected static function labelKey(): string
    {
        return 'product';
    }

    protected static function groupKey(): string
    {
        return 'catalog';
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('name')->label(__('admin.fields.name'))->required()->maxLength(150)->columnSpanFull(),
            TextInput::make('barcode')->label(__('admin.fields.barcode'))->maxLength(32)->extraInputAttributes(['dir' => 'ltr'])
                ->unique(ignoreRecord: true, modifyRuleUsing: fn (Unique $rule) => $rule->where('shop_id', auth()->user()->shop_id))
                ->rule(fn () => function (string $attr, $value, $fail) {
                    if ($value && preg_match('/^\d{13}$/', $value) && ! Ean13::isValid($value)) {
                        $fail(__('admin.messages.bad_ean'));
                    }
                })
                ->helperText(__('admin.fields.barcode_help'))
                ->suffixAction(Action::make('generate')->icon(Heroicon::OutlinedSparkles)->tooltip(__('admin.actions.generate_barcode'))
                    ->action(fn (Set $set) => $set('barcode', self::newInStoreBarcode()))),
            Select::make('category_id')->label(__('admin.resources.category.one'))
                ->relationship('category', 'name', fn (Builder $query) => $query->where('shop_id', auth()->user()->shop_id))
                ->searchable()->preload()->createOptionForm([TextInput::make('name')->label(__('admin.fields.name'))->required()]),
            Select::make('unit')->label(__('admin.fields.unit'))->options(Unit::class)->default(Unit::Piece->value)->required()->live()
                ->afterStateUpdated(fn (Set $set, $state) => $set('sold_by_weight', ($state instanceof Unit ? $state : Unit::tryFrom((string) $state)) === Unit::Kilo)),
            Toggle::make('sold_by_weight')->label(__('admin.fields.sold_by_weight'))->inline(false),
            Fmt::moneyInput('price_minor', __('admin.fields.price'))->required(),
            Fmt::moneyInput('cost_minor', __('admin.fields.cost'))->default(0)
                ->helperText(__('admin.fields.cost_help'))
                ->disabled(fn (string $operation) => $operation === 'edit')->dehydrated(fn (string $operation) => $operation === 'create'),
            Fmt::qtyInput('stock_milli', __('admin.fields.opening_stock'))->default(0)
                ->visibleOn('create')->helperText(__('admin.fields.opening_stock_help')),
            Fmt::qtyInput('low_stock_milli', __('admin.fields.low_stock'))->default(0),
            FileUpload::make('image_path')->label(__('admin.fields.image'))->image()->disk('public')->directory('products')
                ->imageResizeMode('cover')->imageResizeTargetWidth('400')->maxSize(1024),
            Toggle::make('is_active')->label(__('admin.fields.is_active'))->default(true)->inline(false),
        ])->columns(2);
    }

    public static function newInStoreBarcode(): string
    {
        do {
            $code = Ean13::make('20'.str_pad((string) random_int(0, 9_999_999_999), 10, '0', STR_PAD_LEFT));
        } while (Product::withTrashed()->where('shop_id', auth()->user()->shop_id)->where('barcode', $code)->exists());

        return $code;
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('name')
            ->columns([
                ImageColumn::make('image_path')->label('')->disk('public')->circular()->size(32),
                TextColumn::make('name')->label(__('admin.fields.name'))->searchable()->sortable()->wrap(),
                TextColumn::make('barcode')->label(__('admin.fields.barcode'))->searchable()->toggleable(),
                TextColumn::make('category.name')->label(__('admin.resources.category.one'))->toggleable(),
                TextColumn::make('price_minor')->label(__('admin.fields.price'))->formatStateUsing(fn ($state) => Fmt::money($state))->sortable(),
                TextColumn::make('cost_minor')->label(__('admin.fields.cost'))->formatStateUsing(fn ($state) => Fmt::money($state))->toggleable(),
                TextColumn::make('margin')->label(__('admin.fields.margin'))->toggleable(isToggledHiddenByDefault: true)
                    ->state(fn (Product $record) => $record->price_minor > 0 ? round(($record->price_minor - $record->cost_minor) * 100 / $record->price_minor).'%' : '-'),
                TextColumn::make('stock_milli')->label(__('admin.fields.stock'))->sortable()->badge(fn (Product $record) => $record->isLow())
                    ->extraCellAttributes(fn (Product $record) => $record->isLow() ? ['class' => 'dk-low'] : [])
                    ->formatStateUsing(fn (Product $record) => Fmt::qty($record->stock_milli, $record->unit->label())),
            ])
            ->filters([
                SelectFilter::make('category_id')->label(__('admin.resources.category.one'))
                    ->relationship('category', 'name', fn (Builder $query) => $query->where('shop_id', auth()->user()->shop_id)),
                Filter::make('low')->label(__('admin.filters.low_stock'))->query(fn (Builder $query) => $query->lowStock()),
                TernaryFilter::make('is_active')->label(__('admin.fields.is_active')),
            ])
            ->recordActions([
                self::adjustAction(),
                EditAction::make()->color('gray'),
                DeleteAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    BulkAction::make('labels')->label(__('admin.actions.print_labels'))->icon(Heroicon::OutlinedPrinter)
                        ->schema([TextInput::make('copies')->label(__('admin.fields.copies'))->integer()->minValue(1)->maxValue(20)->default(1)])
                        ->action(fn (Collection $records, array $data, $livewire) => $livewire->redirect(
                            route('exports.labels', ['ids' => $records->pluck('id')->implode(','), 'copies' => $data['copies'] ?? 1]))),
                    DeleteBulkAction::make(),
                ]),
            ]);
    }

    public static function adjustAction(): Action
    {
        return Action::make('adjust')->label(__('admin.actions.adjust_stock'))->icon(Heroicon::OutlinedAdjustmentsHorizontal)->color('gray')
            ->schema([
                Select::make('reason')->label(__('admin.fields.reason'))->required()->default(StockReason::Adjust->value)
                    ->options([StockReason::Adjust->value => StockReason::Adjust->label(), StockReason::Damage->value => StockReason::Damage->label()]),
                TextInput::make('qty')->label(__('admin.fields.qty_change'))->required()->regex('/^-?\d+(\.\d{1,3})?$/')
                    ->helperText(__('admin.fields.qty_change_help'))->extraInputAttributes(['dir' => 'ltr']),
                TextInput::make('note')->label(__('admin.fields.notes'))->maxLength(255),
            ])
            ->action(function (Product $record, array $data) {
                try {
                    app(AdjustStock::class)->handle($record, auth()->user(), StockReason::from($data['reason']), $data['qty'], $data['note'] ?? null);
                    Notification::make()->success()->title(__('admin.messages.saved'))->send();
                } catch (BusinessRuleException $e) {
                    Notification::make()->danger()->title($e->getMessage())->send();
                }
            });
    }

    public static function getPages(): array
    {
        return ['index' => ManageProducts::route('/')];
    }
}
