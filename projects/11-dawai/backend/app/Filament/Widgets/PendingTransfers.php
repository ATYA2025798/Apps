<?php

namespace App\Filament\Widgets;

use App\Filament\Resources\Transfers\TransferRequestResource;
use App\Models\TransferRequest;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;

class PendingTransfers extends TableWidget
{
    protected static ?int $sort = 5;

    protected int|string|array $columnSpan = 'full';

    public function table(Table $table): Table
    {
        return $table
            ->heading(__('admin.widgets.pending_transfers'))
            ->query(fn () => TransferRequest::query()->visibleTo(auth()->user())->pending()->with(['offer.batch.medicine', 'fromPharmacy', 'toPharmacy'])->latest('id'))
            ->paginated([5])
            ->emptyStateHeading('✓')
            ->columns([
                TextColumn::make('offer.batch.medicine.name_ar')->label(__('admin.resources.medicine.one'))
                    ->formatStateUsing(fn (TransferRequest $r) => $r->offer?->batch?->medicine?->displayName()),
                TextColumn::make('fromPharmacy.name')->label(__('admin.fields.from_pharmacy')),
                TextColumn::make('toPharmacy.name')->label(__('admin.fields.to_pharmacy')),
                TextColumn::make('quantity')->label(__('admin.fields.quantity')),
                TextColumn::make('status')->label(__('admin.fields.status'))->badge(),
            ])
            ->recordUrl(fn () => TransferRequestResource::getUrl('index'));
    }
}
