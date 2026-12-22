<?php

namespace App\Filament\Resources\StockMovements;

use App\Enums\MovementType;
use App\Filament\Concerns\LocalizedResource;
use App\Filament\Concerns\ScopedToPharmacy;
use App\Filament\Resources\StockMovements\Pages\ListStockMovements;
use App\Filament\Support\Fmt;
use App\Models\StockMovement;
use BackedEnum;
use Filament\Forms\Components\DatePicker;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

/** Read-only stock ledger: every receive, dispense, adjustment, write-off and transfer. */
class StockMovementResource extends Resource
{
    use LocalizedResource, ScopedToPharmacy;

    protected static ?string $model = StockMovement::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedArrowsUpDown;

    protected static ?int $navigationSort = 2;

    protected static function labelKey(): string
    {
        return 'stock_movement';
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
        return $table
            ->defaultSort('id', 'desc')
            ->modifyQueryUsing(fn (Builder $query) => $query->with(['batch.medicine', 'user', 'pharmacy']))
            ->columns([
                TextColumn::make('created_at')->label(__('admin.fields.date'))->formatStateUsing(fn (StockMovement $r) => Fmt::local($r->created_at))->sortable(),
                TextColumn::make('pharmacy.name')->label(__('admin.resources.pharmacy.one'))->visible(self::isAdminViewer())->toggleable(),
                TextColumn::make('batch.medicine.name_ar')->label(__('admin.resources.medicine.one'))->wrap()
                    ->description(fn (StockMovement $r) => $r->batch?->medicine ? Fmt::ltr($r->batch->medicine->strength) : null),
                TextColumn::make('batch.batch_no')->label(__('admin.fields.batch_no')),
                TextColumn::make('type')->label(__('admin.fields.type'))->badge(),
                TextColumn::make('quantity')->label(__('admin.fields.quantity'))->weight('bold')
                    ->formatStateUsing(fn (int $state) => Fmt::ltr(($state > 0 ? '+' : '').$state))->color(fn (int $state) => $state > 0 ? 'success' : 'danger'),
                TextColumn::make('user.name')->label(__('admin.fields.user'))->placeholder(__('admin.fields.system'))->toggleable(),
                TextColumn::make('reason')->label(__('admin.fields.reason'))->wrap()->toggleable(),
            ])
            ->filters([
                SelectFilter::make('type')->label(__('admin.fields.type'))->options(MovementType::class),
                SelectFilter::make('pharmacy_id')->label(__('admin.resources.pharmacy.one'))->relationship('pharmacy', 'name')->visible(self::isAdminViewer()),
                Filter::make('period')->schema([
                    DatePicker::make('from')->label(__('admin.fields.from')),
                    DatePicker::make('to')->label(__('admin.fields.to')),
                ])->query(fn (Builder $query, array $data) => $query
                    ->when($data['from'] ?? null, fn ($query, $d) => $query->whereDate('created_at', '>=', $d))
                    ->when($data['to'] ?? null, fn ($query, $d) => $query->whereDate('created_at', '<=', $d))),
            ]);
    }

    public static function getPages(): array
    {
        return ['index' => ListStockMovements::route('/')];
    }
}
