<?php

namespace App\Filament\Widgets;

use App\Models\InventoryItem;
use App\Support\Qty;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;

class LowStock extends TableWidget
{
    protected static ?int $sort = 4;

    protected int|string|array $columnSpan = 'full';

    public function table(Table $table): Table
    {
        return $table
            ->heading(__('admin.widgets.low_stock'))
            ->query(InventoryItem::query()->low()->orderBy('name'))
            ->paginated([5])
            ->emptyStateHeading('✓')
            ->emptyStateDescription(null)
            ->columns([
                TextColumn::make('name')->label(__('admin.fields.name')),
                TextColumn::make('quantity')->label(__('admin.fields.quantity'))->badge()->color('danger')
                    ->formatStateUsing(fn (InventoryItem $record) => Qty::display($record->quantity).' '.$record->unit),
                TextColumn::make('alert_threshold')->label(__('admin.fields.alert_threshold'))
                    ->formatStateUsing(fn (InventoryItem $record) => Qty::display($record->alert_threshold).' '.$record->unit),
            ]);
    }
}
