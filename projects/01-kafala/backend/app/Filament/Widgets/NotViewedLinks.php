<?php

namespace App\Filament\Widgets;

use App\Enums\DeliveryStatus;
use App\Filament\Resources\Deliveries\DeliveryResource;
use App\Models\Delivery;
use App\Support\Period;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;

/** Sponsors who have not opened an approved delivery link for 3+ days → resend via WhatsApp. */
class NotViewedLinks extends TableWidget
{
    protected static ?int $sort = 3;

    protected int|string|array $columnSpan = ['default' => 'full', 'xl' => 5];

    public function table(Table $table): Table
    {
        return $table
            ->heading(__('admin.widgets.not_viewed_table'))
            ->query(Delivery::query()->with(['sponsorship.sponsor', 'sponsorship.orphan', 'shareLink'])
                ->where('status', DeliveryStatus::Approved)
                ->whereHas('shareLink', fn ($q) => $q->whereNull('first_viewed_at')->where('created_at', '<=', now()->subDays(3)))
                ->oldest('reviewed_at'))
            ->paginated([5])
            ->emptyStateHeading(__('admin.widgets.not_viewed_empty'))
            ->emptyStateDescription(null)->emptyStateIcon(Heroicon::OutlinedCheck)
            ->columns([
                TextColumn::make('sponsorship.sponsor.name')->label(__('admin.fields.sponsor'))->extraAttributes(['class' => 'ui-name']),
                TextColumn::make('period_month')->label(__('admin.fields.period_month'))->formatStateUsing(fn (string $state) => Period::label($state)),
                TextColumn::make('reviewed_at')->label(__('admin.fields.reviewed_at'))->since(),
                TextColumn::make('shareLink.sent_at')->label(__('admin.fields.sent_at'))->since()->placeholder(__('admin.messages.not_sent')),
            ])
            ->recordActions([DeliveryResource::whatsappAction()]);
    }
}
