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
    protected static ?int $sort = 4;

    public function table(Table $table): Table
    {
        return $table
            ->heading(__('admin.widgets.low_stock_list'))
            ->query(Product::query()->forShop(auth()->user())->lowStock()->orderBy('stock_milli'))
            ->paginated([10])
            ->emptyStateHeading('✓')
            ->columns([
                TextColumn::make('name')->label(__('admin.fields.name'))->wrap(),
                TextColumn::make('stock_milli')->label(__('admin.fields.stock'))->badge()->color('danger')
                    ->formatStateUsing(fn (Product $record) => Fmt::qty($record->stock_milli, $record->unit->label())),
                TextColumn::make('low_stock_milli')->label(__('admin.fields.low_stock'))->formatStateUsing(fn (Product $record) => Fmt::qty($record->low_stock_milli)),
            ])
            ->recordActions([ProductResource::adjustAction()]);
    }
}
