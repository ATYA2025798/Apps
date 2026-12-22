<?php

namespace App\Filament\Widgets;

use App\Filament\Resources\Inventory\InventoryItemResource;
use App\Models\InventoryItem;
use App\Support\Qty;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;

class LowStock extends TableWidget
{
    protected static ?int $sort = 3;

    protected int|string|array $columnSpan = ['default' => 'full', 'xl' => 5];

    public function table(Table $table): Table
    {
        return $table
            ->heading(__('admin.widgets.low_stock'))
            ->query(InventoryItem::query()->low()->orderBy('name'))
            ->paginated([5])
            ->emptyStateHeading(__('admin.widgets.stock_enough'))
            ->emptyStateIcon(Heroicon::OutlinedCheck)
            ->recordUrl(InventoryItemResource::getUrl('index', ['filters' => ['low' => ['isActive' => true]]]))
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
