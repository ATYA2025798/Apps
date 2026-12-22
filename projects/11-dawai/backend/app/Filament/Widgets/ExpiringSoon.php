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
    protected static ?int $sort = 3;

    protected int|string|array $columnSpan = ['default' => 1, 'xl' => 7];

    public function table(Table $table): Table
    {
        $u = auth()->user();

        return $table
            ->heading(__('admin.widgets.expiring_soon'))
            ->query(fn () => Batch::query()->visibleTo($u)->expiringWithin(30)->with(['medicine', 'pharmacy'])->orderBy('expiry_date'))
            ->paginated([5])
            ->emptyStateHeading(__('admin.widgets.none_expiring'))
            ->columns([
                TextColumn::make('medicine.name_ar')->label(__('admin.resources.medicine.one'))->formatStateUsing(fn (Batch $r) => Fmt::medicine($r->medicine))
                    ->description(fn (Batch $r) => $u->isAdmin() ? $r->pharmacy?->name : __('admin.fields.batch_no').' '.$r->batch_no),
                TextColumn::make('expiry_date')->label(__('admin.fields.expiry_date'))
                    ->formatStateUsing(fn (Batch $r) => Fmt::life($r->expiry_date)),
                TextColumn::make('quantity')->label(__('admin.fields.quantity')),
            ])
            ->recordActions([BatchResource::offerAction()]);
    }
}
