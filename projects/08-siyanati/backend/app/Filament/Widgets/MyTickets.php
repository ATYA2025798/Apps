<?php

namespace App\Filament\Widgets;

use App\Filament\Resources\Tickets\TicketResource;
use App\Models\Ticket;
use App\Support\Clock;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;

/** Technician's dashboard: his open tickets by priority. */
class MyTickets extends TableWidget
{
    protected static ?int $sort = 1;

    protected int|string|array $columnSpan = 'full';

    public static function canView(): bool
    {
        return (bool) auth()->user()?->isTechnician();
    }

    public function table(Table $table): Table
    {
        return $table
            ->heading(__('admin.kanban.mine'))
            ->query(fn () => Ticket::query()->where('technician_id', auth()->id())->open()->with(['device', 'customer'])->byPriority())
            ->columns([
                TextColumn::make('number')->label(__('admin.fields.number'))->extraAttributes(['class' => 'ui-name', 'dir' => 'ltr']),
                TextColumn::make('device.model')->label(__('admin.fields.device'))->formatStateUsing(fn (Ticket $record) => $record->device?->title()),
                TextColumn::make('status')->label(__('admin.fields.status'))->badge(),
                TextColumn::make('priority')->label(__('admin.fields.priority'))->badge(),
                TextColumn::make('due_at')->label(__('admin.fields.due_at'))->dateTime('Y-m-d H:i', Clock::TZ)
                    ->color(fn (Ticket $record) => $record->isOverdue() ? 'danger' : null),
            ])
            ->recordUrl(fn (Ticket $record) => TicketResource::getUrl('view', ['record' => $record]));
    }
}
