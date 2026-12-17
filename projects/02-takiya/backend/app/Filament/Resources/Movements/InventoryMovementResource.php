<?php

namespace App\Filament\Resources\Movements;

use App\Enums\MovementSource;
use App\Enums\MovementType;
use App\Filament\Concerns\LocalizedResource;
use App\Filament\Resources\Movements\Pages\ListInventoryMovements;
use App\Filament\Support\Fmt;
use App\Models\InventoryMovement;
use App\Support\Qty;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

/** Read-only stock ledger. */
class InventoryMovementResource extends Resource
{
    use LocalizedResource;

    protected static ?string $model = InventoryMovement::class;

    protected static ?string $slug = 'stock-movements';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedArrowsRightLeft;

    protected static ?int $navigationSort = 2;

    protected static function labelKey(): string
    {
        return 'movement';
    }

    protected static function groupKey(): string
    {
        return 'kitchen';
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function canViewAny(): bool
    {
        return (bool) auth()->user()?->isStaff();
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('occurred_at', 'desc')
            ->columns([
                TextColumn::make('occurred_at')->label(__('admin.fields.date'))->formatStateUsing(fn (InventoryMovement $record) => Fmt::local($record->occurred_at))->sortable(),
                TextColumn::make('item.name')->label(__('admin.resources.item.one'))->searchable(),
                TextColumn::make('type')->label(__('admin.fields.type'))->badge(),
                TextColumn::make('source')->label(__('admin.fields.source'))->badge(),
                TextColumn::make('quantity')->label(__('admin.fields.quantity'))
                    ->formatStateUsing(fn (InventoryMovement $record) => ($record->type === MovementType::Out ? '−' : '+').Qty::display($record->quantity).' '.$record->item?->unit),
                TextColumn::make('unit_cost_minor')->label(__('admin.fields.unit_cost_ils'))->formatStateUsing(fn ($state) => Fmt::money($state, 'ILS'))->placeholder('-'),
                TextColumn::make('batch.dish')->label(__('admin.resources.batch.one'))->placeholder('-'),
                TextColumn::make('user.name')->label(__('admin.fields.created_by'))->placeholder('-'),
                TextColumn::make('note')->label(__('admin.fields.notes'))->limit(40)->placeholder('-'),
            ])
            ->filters([
                SelectFilter::make('item_id')->label(__('admin.resources.item.one'))->relationship('item', 'name'),
                SelectFilter::make('type')->label(__('admin.fields.type'))->options(MovementType::class),
                SelectFilter::make('source')->label(__('admin.fields.source'))->options(MovementSource::class),
            ]);
    }

    public static function getPages(): array
    {
        return ['index' => ListInventoryMovements::route('/')];
    }
}
