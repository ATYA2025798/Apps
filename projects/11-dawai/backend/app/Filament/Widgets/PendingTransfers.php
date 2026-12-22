<?php

namespace App\Filament\Widgets;

use App\Filament\Resources\Transfers\TransferRequestResource;
use App\Filament\Support\Fmt;
use App\Models\TransferRequest;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;

class PendingTransfers extends TableWidget
{
    protected static ?int $sort = 6;

    protected int|string|array $columnSpan = ['default' => 1, 'xl' => 5];

    public function table(Table $table): Table
    {
        return $table
            ->heading(__('admin.widgets.pending_transfers'))
            ->query(fn () => TransferRequest::query()->visibleTo(auth()->user())->pending()->with(['offer.batch.medicine', 'fromPharmacy', 'toPharmacy'])->latest('id'))
            ->paginated([5])
            ->emptyStateHeading(__('admin.widgets.none_pending'))
            ->columns([
                TextColumn::make('offer.batch.medicine.name_ar')->label(__('admin.resources.medicine.one'))
                    ->formatStateUsing(fn (TransferRequest $r) => Fmt::medicine($r->offer?->batch?->medicine))
                    ->description(fn (TransferRequest $r) => __('admin.widgets.route', ['from' => $r->fromPharmacy?->name, 'to' => $r->toPharmacy?->name]))->wrap(),
                TextColumn::make('quantity')->label(__('admin.fields.quantity')),
                TextColumn::make('status')->label(__('admin.fields.status'))->badge(),
            ])
            ->recordUrl(fn () => TransferRequestResource::getUrl('index'));
    }
}
