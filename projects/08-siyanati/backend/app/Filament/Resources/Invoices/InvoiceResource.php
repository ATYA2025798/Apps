<?php

namespace App\Filament\Resources\Invoices;

use App\Enums\PaymentMethod;
use App\Filament\Concerns\LocalizedResource;
use App\Filament\Resources\Invoices\Pages\ManageInvoices;
use App\Filament\Resources\Tickets\TicketResource;
use App\Models\Invoice;
use App\Support\Clock;
use App\Support\Money;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\DatePicker;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

/** Invoices are issued from the ticket page (IssueInvoice); this list is for follow-up and accounting. */
class InvoiceResource extends Resource
{
    use LocalizedResource;

    protected static ?string $model = Invoice::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedReceiptPercent;

    protected static ?int $navigationSort = 2;

    protected static function labelKey(): string
    {
        return 'invoice';
    }

    protected static function groupKey(): string
    {
        return 'store';
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function table(Table $table): Table
    {
        $money = fn ($state) => Money::format($state);

        return $table
            ->defaultSort('created_at', 'desc')
            ->modifyQueryUsing(fn (Builder $query) => $query->with(['ticket.customer', 'ticket.device']))
            ->columns([
                TextColumn::make('ticket.number')->label(__('admin.fields.number'))->searchable()->weight('bold')
                    ->url(fn (Invoice $record) => TicketResource::getUrl('view', ['record' => $record->ticket_id])),
                TextColumn::make('ticket.customer.name')->label(__('admin.fields.customer')),
                TextColumn::make('labor')->label(__('admin.fields.labor'))->formatStateUsing($money)->toggleable(),
                TextColumn::make('parts_total')->label(__('admin.fields.parts_total'))->formatStateUsing($money)->toggleable(),
                TextColumn::make('discount')->label(__('admin.fields.discount'))->formatStateUsing($money)->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('total')->label(__('admin.fields.total'))->formatStateUsing($money)->sortable()->weight('bold'),
                TextColumn::make('deposit')->label(__('admin.fields.deposit'))->formatStateUsing($money)->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('remaining')->label(__('admin.fields.remaining'))->formatStateUsing($money)->sortable()
                    ->color(fn ($state) => $state > 0 ? 'danger' : 'success'),
                TextColumn::make('payment_method')->label(__('admin.fields.payment_method'))->badge()->placeholder(__('admin.fields.not_yet')),
                TextColumn::make('paid_at')->label(__('admin.fields.paid_at'))->dateTime('Y-m-d H:i', Clock::TZ)->sortable()->placeholder(__('admin.fields.not_yet')),
            ])
            ->filters([
                TernaryFilter::make('paid')->label(__('admin.fields.paid'))
                    ->queries(true: fn (Builder $query) => $query->paid(), false: fn (Builder $query) => $query->where(fn ($w) => $w->whereNull('paid_at')->orWhere('remaining', '>', 0))),
                SelectFilter::make('payment_method')->label(__('admin.fields.payment_method'))->options(PaymentMethod::class),
                Filter::make('range')->schema([
                    DatePicker::make('from')->label(__('admin.reports.from')),
                    DatePicker::make('to')->label(__('admin.reports.to')),
                ])->query(fn (Builder $query, array $data) => $query
                    ->when($data['from'] ?? null, fn ($w, $v) => $w->where('paid_at', '>=', Clock::at(substr((string) $v, 0, 10), '00:00')))
                    ->when($data['to'] ?? null, fn ($w, $v) => $w->where('paid_at', '<', Clock::at(substr((string) $v, 0, 10), '00:00')->addDay()))),
            ])
            ->recordActions([
                Action::make('open')->label(__('admin.resources.ticket.one'))->icon(Heroicon::OutlinedArrowTopRightOnSquare)->color('gray')
                    ->url(fn (Invoice $record) => TicketResource::getUrl('view', ['record' => $record->ticket_id])),
            ]);
    }

    public static function getPages(): array
    {
        return ['index' => ManageInvoices::route('/')];
    }
}
