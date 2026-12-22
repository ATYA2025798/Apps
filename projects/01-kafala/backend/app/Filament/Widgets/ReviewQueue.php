<?php

namespace App\Filament\Widgets;

use App\Enums\DeliveryStatus;
use App\Filament\Resources\Deliveries\DeliveryResource;
use App\Models\Delivery;
use App\Support\Period;
use Filament\Actions\Action;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;

class ReviewQueue extends TableWidget
{
    protected static ?int $sort = 2;

    protected int|string|array $columnSpan = ['default' => 'full', 'xl' => 7];

    public function table(Table $table): Table
    {
        return $table
            ->heading(__('admin.widgets.review_queue'))
            ->query(Delivery::query()->with(['sponsorship.orphan', 'session.agent'])->where('status', DeliveryStatus::Uploaded)->oldest('delivered_at'))
            ->paginated([5])
            ->emptyStateHeading(__('admin.widgets.review_empty'))
            ->emptyStateDescription(null)->emptyStateIcon(Heroicon::OutlinedCheck)
            ->columns([
                TextColumn::make('sponsorship.orphan.full_name')->label(__('admin.fields.orphan'))->extraAttributes(['class' => 'ui-name']),
                TextColumn::make('period_month')->label(__('admin.fields.period_month'))->formatStateUsing(fn (string $state) => Period::label($state)),
                TextColumn::make('session.agent.name')->label(__('admin.fields.agent'))->limit(18)->visibleFrom('2xl'),
                TextColumn::make('delivered_at')->label(__('admin.fields.delivered_at'))->since(),
            ])
            ->recordActions([
                Action::make('review')->label(__('admin.actions.review'))
                    ->url(fn (Delivery $record) => DeliveryResource::getUrl('view', ['record' => $record])),
            ]);
    }
}
