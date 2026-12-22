<?php

namespace App\Filament\Widgets;

use App\Filament\Resources\Products\ProductResource;
use App\Filament\Support\Fmt;
use App\Models\Product;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;

class LowStock extends TableWidget
{
    protected static ?int $sort = 6;

    protected int|string|array $columnSpan = 'full';

    public function table(Table $table): Table
    {
        return $table
            ->heading(__('admin.widgets.low_stock_list'))
            ->query(Product::query()->forShop(auth()->user())->lowStock()->with('category')->orderBy('stock_milli'))
            ->paginated([10])
            ->emptyStateHeading(__('admin.widgets.nothing_low'))->emptyStateDescription(null)
            ->columns([
                TextColumn::make('name')->label(__('admin.fields.name'))->wrap(),
                TextColumn::make('category.name')->label(__('admin.resources.category.one'))->placeholder('-'),
                TextColumn::make('stock_milli')->label(__('admin.fields.stock'))->badge()->extraCellAttributes(['class' => 'dk-low'])
                    ->formatStateUsing(fn (Product $record) => Fmt::qty($record->stock_milli, $record->unit->label())),
                TextColumn::make('low_stock_milli')->label(__('admin.fields.low_stock'))->formatStateUsing(fn (Product $record) => Fmt::qty($record->low_stock_milli)),
            ])
            ->recordActions([ProductResource::adjustAction()]);
    }
}
