<?php

namespace App\Filament\Widgets;

use App\Filament\Resources\Sales\SaleResource;
use App\Filament\Support\Fmt;
use App\Models\Sale;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;

/** Offline credit sales that went over the customer's limit without a valid owner PIN. */
class NeedsReview extends TableWidget
{
    protected static ?int $sort = 0;

    protected int|string|array $columnSpan = 'full';

    public static function canView(): bool
    {
        return Sale::query()->forShop(auth()->user())->needsReview()->exists();
    }

    public function table(Table $table): Table
    {
        return $table
            ->heading(__('admin.widgets.needs_review'))
            ->description(__('admin.widgets.needs_review_desc'))
            ->query(Sale::query()->forShop(auth()->user())->needsReview()->with(['customer', 'cashier'])->latest('sold_at'))
            ->paginated([5])
            ->columns([
                TextColumn::make('number')->label(__('admin.fields.number')),
                TextColumn::make('sold_at')->label(__('admin.fields.date'))->formatStateUsing(fn (Sale $record) => Fmt::local($record->sold_at)),
                TextColumn::make('customer.name')->label(__('admin.resources.customer.one')),
                TextColumn::make('cashier.name')->label(__('admin.fields.cashier')),
                TextColumn::make('debt_minor')->label(__('enums.payment_method.debt'))->formatStateUsing(fn ($state) => Fmt::money($state)),
            ])
            ->recordActions([SaleResource::reviewAction()]);
    }
}
