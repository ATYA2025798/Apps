<?php

namespace App\Filament\Widgets;

use App\Filament\Resources\Batches\BatchResource;
use App\Filament\Support\Fmt;
use App\Models\Batch;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;

class ExpiringSoon extends TableWidget
{
    protected static ?int $sort = 4;

    public function table(Table $table): Table
    {
        $u = auth()->user();

        return $table
            ->heading(__('admin.widgets.expiring_soon'))
            ->query(fn () => Batch::query()->visibleTo($u)->expiringWithin(30)->with(['medicine', 'pharmacy'])->orderBy('expiry_date'))
            ->paginated([5])
            ->emptyStateHeading('✓')
            ->columns([
                TextColumn::make('medicine.name_ar')->label(__('admin.resources.medicine.one'))->formatStateUsing(fn (Batch $r) => $r->medicine?->displayName())
                    ->description(fn (Batch $r) => $u->isAdmin() ? $r->pharmacy?->name : $r->batch_no),
                TextColumn::make('expiry_date')->label(__('admin.fields.expiry_date'))->badge()
                    ->formatStateUsing(fn (Batch $r) => Fmt::expiry($r->expiry_date))->color(fn (Batch $r) => Fmt::bandColor($r->expiry_date)),
                TextColumn::make('quantity')->label(__('admin.fields.quantity')),
            ])
            ->recordActions([BatchResource::offerAction()]);
    }
}
