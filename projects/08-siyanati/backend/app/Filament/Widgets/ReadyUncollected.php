<?php

namespace App\Filament\Widgets;

use App\Filament\Resources\Tickets\TicketResource;
use App\Filament\Support\TicketActions;
use App\Models\Ticket;
use App\Queries\ShopStats;
use App\Support\Clock;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;

/** Spec §5: devices ready but not collected for more than 7 days — with a WhatsApp reminder button. */
class ReadyUncollected extends TableWidget
{
    protected static ?int $sort = 4;

    protected int|string|array $columnSpan = 'full';

    public static function canView(): bool
    {
        return (bool) auth()->user()?->isFrontDesk();
    }

    public function table(Table $table): Table
    {
        return $table
            ->heading(__('admin.widgets.ready_list', ['days' => config('siyanati.ready_uncollected_days')]))
            ->query(fn () => app(ShopStats::class)->readyUncollectedQuery()->with(['customer', 'device'])->orderBy('ready_at'))
            ->paginated([5, 10])
            ->defaultPaginationPageOption(5)
            ->columns([
                TextColumn::make('number')->label(__('admin.fields.number'))->weight('bold')
                    ->url(fn (Ticket $record) => TicketResource::getUrl('view', ['record' => $record])),
                TextColumn::make('customer.name')->label(__('admin.fields.customer'))->description(fn (Ticket $record) => $record->customer?->phone),
                TextColumn::make('device.model')->label(__('admin.fields.device'))->formatStateUsing(fn (Ticket $record) => $record->device?->title()),
                TextColumn::make('ready_at')->label(__('admin.fields.ready_at'))->dateTime('Y-m-d', Clock::TZ),
                TextColumn::make('waiting')->label(__('admin.widgets.days_waiting'))->state(fn (Ticket $record) => (int) $record->ready_at->diffInDays(now()))
                    ->badge()->color('warning'),
            ])
            ->recordActions([TicketActions::whatsapp()]);
    }
}
