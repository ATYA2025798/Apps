<?php

namespace App\Filament\Widgets;

use App\Enums\DeliveryStatus;
use App\Filament\Resources\Deliveries\DeliveryResource;
use App\Models\Delivery;
use Filament\Actions\Action;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;

class ReviewQueue extends TableWidget
{
    protected static ?int $sort = 2;

    protected int|string|array $columnSpan = 'full';

    public function table(Table $table): Table
    {
        return $table
            ->heading(__('admin.widgets.review_queue'))
            ->query(Delivery::query()->with(['sponsorship.orphan', 'session.agent'])->where('status', DeliveryStatus::Uploaded)->oldest('delivered_at'))
            ->paginated([5])
            ->emptyStateHeading('✓')
            ->emptyStateDescription(null)
            ->columns([
                TextColumn::make('sponsorship.orphan.full_name')->label(__('admin.fields.orphan')),
                TextColumn::make('period_month')->label(__('admin.fields.period_month')),
                TextColumn::make('session.agent.name')->label(__('admin.fields.agent')),
                TextColumn::make('delivered_at')->label(__('admin.fields.delivered_at'))->since(),
            ])
            ->recordActions([
                Action::make('review')->label(__('admin.actions.approve').' / '.__('admin.actions.reject'))
                    ->url(fn (Delivery $record) => DeliveryResource::getUrl('view', ['record' => $record])),
            ]);
    }
}
