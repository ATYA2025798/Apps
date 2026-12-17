<?php

namespace App\Filament\Resources\StockMovements;

use App\Enums\StockReason;
use App\Filament\Concerns\LocalizedResource;
use App\Filament\Concerns\ScopedToShop;
use App\Filament\Resources\StockMovements\Pages\ListStockMovements;
use App\Filament\Support\Fmt;
use App\Models\StockMovement;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class StockMovementResource extends Resource
{
    use LocalizedResource, ScopedToShop;

    protected static ?string $model = StockMovement::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedArrowsRightLeft;

    protected static ?int $navigationSort = 3;

    protected static function labelKey(): string
    {
        return 'movement';
    }

    protected static function groupKey(): string
    {
        return 'stock';
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function table(Table $table): Table
    {
        return $table->defaultSort('id', 'desc')
            ->modifyQueryUsing(fn (Builder $query) => $query->with(['product', 'user']))
            ->columns([
                TextColumn::make('created_at')->label(__('admin.fields.date'))->formatStateUsing(fn (StockMovement $record) => Fmt::local($record->created_at)),
                TextColumn::make('product.name')->label(__('admin.resources.product.one'))->searchable(),
                TextColumn::make('reason')->label(__('admin.fields.reason'))->badge(),
                TextColumn::make('qty_milli')->label(__('admin.fields.quantity'))
                    ->formatStateUsing(fn ($state) => ($state > 0 ? '+' : '').Fmt::qty((int) $state))->color(fn ($state) => $state < 0 ? 'danger' : 'success'),
                TextColumn::make('user.name')->label(__('admin.fields.by'))->placeholder('-'),
                TextColumn::make('note')->label(__('admin.fields.notes'))->placeholder('-'),
            ])
            ->filters([
                SelectFilter::make('reason')->label(__('admin.fields.reason'))->options(StockReason::class),
                SelectFilter::make('product_id')->label(__('admin.resources.product.one'))->searchable()
                    ->relationship('product', 'name', fn (Builder $query) => $query->where('shop_id', auth()->user()->shop_id)),
            ]);
    }

    public static function getPages(): array
    {
        return ['index' => ListStockMovements::route('/')];
    }
}
