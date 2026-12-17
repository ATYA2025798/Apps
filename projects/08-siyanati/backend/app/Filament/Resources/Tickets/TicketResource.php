<?php

namespace App\Filament\Resources\Tickets;

use App\Enums\CheckResult;
use App\Enums\TicketPriority;
use App\Enums\TicketStatus;
use App\Filament\Concerns\LocalizedResource;
use App\Filament\Concerns\ScopesToUser;
use App\Filament\Resources\Tickets\Pages\EditTicket;
use App\Filament\Resources\Tickets\Pages\ListTickets;
use App\Filament\Resources\Tickets\Pages\ViewTicket;
use App\Models\Ticket;
use App\Models\TicketEvent;
use App\Models\TicketPart;
use App\Models\TicketPhoto;
use App\Models\User;
use App\Support\Clock;
use App\Support\Money;
use BackedEnum;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Infolists\Components\ViewEntry;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class TicketResource extends Resource
{
    use LocalizedResource, ScopesToUser;

    protected static ?string $model = Ticket::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedWrenchScrewdriver;

    protected static ?int $navigationSort = 3;

    protected static ?string $recordTitleAttribute = 'number';

    protected static function labelKey(): string
    {
        return 'ticket';
    }

    protected static function groupKey(): string
    {
        return 'workshop';
    }

    /** New tickets are created through the intake wizard only. */
    public static function canCreate(): bool
    {
        return false;
    }

    public static function getGloballySearchableAttributes(): array
    {
        return ['number', 'customer.name', 'customer.phone', 'device.model', 'device.imei'];
    }

    /** @return array<int, string> */
    public static function technicianOptions(): array
    {
        return User::query()->technicians()->orderBy('name')->pluck('name', 'id')->all();
    }

    /** Front-desk edit: assignment, priority, promised date, problem text. Status changes go through actions. */
    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('technician_id')->label(__('admin.fields.technician'))->options(fn () => static::technicianOptions())->searchable(),
            Select::make('priority')->label(__('admin.fields.priority'))->options(TicketPriority::class)->required(),
            DateTimePicker::make('due_at')->label(__('admin.fields.due_at'))->seconds(false)->timezone(Clock::TZ),
            Textarea::make('problem')->label(__('admin.fields.problem'))->required()->maxLength(2000)->columnSpanFull(),
            Textarea::make('intake_notes')->label(__('admin.fields.intake_notes'))->maxLength(1000)->columnSpanFull(),
        ])->columns(3);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->modifyQueryUsing(fn (Builder $query) => $query->with(['customer', 'device', 'technician', 'invoice']))
            ->columns([
                TextColumn::make('number')->label(__('admin.fields.number'))->searchable()->sortable()->weight('bold')
                    ->extraAttributes(['dir' => 'ltr']),
                TextColumn::make('customer.name')->label(__('admin.fields.customer'))->description(fn (Ticket $record) => $record->customer?->phone)
                    ->searchable(query: fn (Builder $query, string $search) => $query->whereHas('customer', fn ($c) => $c->where('name', 'like', "%{$search}%")->orWhere('phone', 'like', "%{$search}%"))),
                TextColumn::make('device.model')->label(__('admin.fields.device'))->formatStateUsing(fn (Ticket $record) => $record->device?->title())
                    ->description(fn (Ticket $record) => $record->device?->imei)
                    ->searchable(query: fn (Builder $query, string $search) => $query->whereHas('device', fn ($d) => $d->where('model', 'like', "%{$search}%")->orWhere('brand', 'like', "%{$search}%")->orWhere('imei', 'like', "%{$search}%"))),
                TextColumn::make('status')->label(__('admin.fields.status'))->badge()->sortable(),
                TextColumn::make('priority')->label(__('admin.fields.priority'))->badge()->sortable(),
                TextColumn::make('technician.name')->label(__('admin.fields.technician'))->placeholder('—'),
                IconColumn::make('warranty_claim_of')->label(__('admin.fields.under_warranty'))->boolean()
                    ->state(fn (Ticket $record) => $record->warranty_claim_of !== null)->trueIcon(Heroicon::OutlinedShieldCheck)->falseIcon('')->toggleable(),
                TextColumn::make('due_at')->label(__('admin.fields.due_at'))->dateTime('Y-m-d H:i', Clock::TZ)->sortable()
                    ->color(fn (Ticket $record) => $record->isOverdue() ? 'danger' : null),
                TextColumn::make('invoice.remaining')->label(__('admin.fields.remaining'))->formatStateUsing(fn ($state) => Money::format($state))
                    ->placeholder('—')->toggleable(),
                TextColumn::make('created_at')->label(__('admin.fields.created_at'))->since(Clock::TZ)->sortable()->toggleable(),
            ])
            ->filters([
                Filter::make('open')->label(__('admin.widgets.open_tickets'))->default()->query(fn (Builder $query) => $query->open()),
                SelectFilter::make('status')->label(__('admin.fields.status'))->options(TicketStatus::class)->multiple(),
                SelectFilter::make('priority')->label(__('admin.fields.priority'))->options(TicketPriority::class),
                SelectFilter::make('technician_id')->label(__('admin.fields.technician'))->options(fn () => static::technicianOptions()),
                TernaryFilter::make('warranty')->label(__('admin.fields.under_warranty'))
                    ->queries(true: fn (Builder $query) => $query->whereNotNull('warranty_claim_of'), false: fn (Builder $query) => $query->whereNull('warranty_claim_of')),
                Filter::make('overdue')->label(__('admin.kanban.overdue'))->query(fn (Builder $query) => $query->open()
                    ->where('status', '!=', TicketStatus::Ready->value)->where('due_at', '<', now())),
            ])
            ->recordActions([ViewAction::make()]);
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema->components([
            Grid::make(['default' => 1, 'lg' => 3])->columnSpanFull()->schema([
                Section::make(__('admin.fields.status'))->columnSpan(['lg' => 2])->columns(3)->schema([
                    TextEntry::make('status')->label(__('admin.fields.status'))->badge(),
                    TextEntry::make('priority')->label(__('admin.fields.priority'))->badge(),
                    TextEntry::make('technician.name')->label(__('admin.fields.technician'))->placeholder('—'),
                    TextEntry::make('due_at')->label(__('admin.fields.due_at'))->dateTime('Y-m-d H:i', Clock::TZ)
                        ->color(fn (Ticket $record) => $record->isOverdue() ? 'danger' : null),
                    TextEntry::make('created_at')->label(__('admin.fields.age'))->since(Clock::TZ),
                    TextEntry::make('warrantyClaim.ticket.number')->label(__('admin.fields.under_warranty'))->placeholder('—')
                        ->icon(Heroicon::OutlinedShieldCheck)->color('success'),
                    TextEntry::make('problem')->label(__('admin.fields.problem'))->columnSpanFull(),
                    TextEntry::make('intake_notes')->label(__('admin.fields.intake_notes'))->placeholder('—')->columnSpanFull(),
                ]),
                Section::make(__('admin.fields.customer'))->columnSpan(1)->schema([
                    TextEntry::make('customer.name')->label(__('admin.fields.name')),
                    TextEntry::make('customer.phone')->label(__('admin.fields.phone'))->extraAttributes(['dir' => 'ltr'])->copyable(),
                    TextEntry::make('device_title')->label(__('admin.fields.device'))
                        ->state(fn (Ticket $record) => $record->device->type->label().' — '.$record->device->title().($record->device->color ? ' ('.$record->device->color.')' : '')),
                    TextEntry::make('device.imei')->label(__('admin.fields.imei'))->placeholder('—')->copyable(),
                    TextEntry::make('tracking')->label(__('admin.fields.tracking_link'))->state(fn (Ticket $record) => $record->trackingUrl())
                        ->url(fn (Ticket $record) => $record->trackingUrl(), true)->copyable()->limit(40),
                ]),
            ]),
            Grid::make(['default' => 1, 'lg' => 3])->columnSpanFull()->schema([
                Section::make(__('admin.fields.intake_check'))->columnSpan(['lg' => 2])->columns(4)->schema(array_merge(
                    array_map(fn (string $item) => TextEntry::make('intake_check.'.$item)->label(__('enums.check_item.'.$item))->badge()
                        ->formatStateUsing(fn ($state) => CheckResult::tryFrom((string) $state)?->label())
                        ->color(fn ($state) => CheckResult::tryFrom((string) $state)?->color()), CheckResult::ITEMS),
                    [TextEntry::make('accessories')->label(__('admin.fields.accessories'))->badge()->placeholder('—')->columnSpan(2),
                        TextEntry::make('lock_type')->label(__('admin.fields.lock_type'))->badge(),
                        TextEntry::make('estimate')->label(__('admin.fields.estimate'))->formatStateUsing(fn ($state) => Money::format($state))->placeholder('—'),
                        TextEntry::make('deposit')->label(__('admin.fields.deposit'))->formatStateUsing(fn ($state) => Money::format($state))]
                )),
                Section::make(__('admin.fields.quote'))->columnSpan(1)->schema([
                    TextEntry::make('latestQuote.status')->label(__('admin.fields.quote_status'))->badge()->placeholder('—'),
                    TextEntry::make('latestQuote.total')->label(__('admin.fields.total'))->formatStateUsing(fn ($state) => Money::format($state))->placeholder('—'),
                    TextEntry::make('latestQuote.decided_at')->label(__('admin.fields.updated_at'))->dateTime('Y-m-d H:i', Clock::TZ)->placeholder('—'),
                    TextEntry::make('invoice.total')->label(__('admin.resources.invoice.one'))->formatStateUsing(fn ($state) => Money::format($state))->placeholder('—'),
                    TextEntry::make('invoice.remaining')->label(__('admin.fields.remaining'))->formatStateUsing(fn ($state) => Money::format($state))->placeholder('—')
                        ->color(fn ($state) => $state ? 'danger' : 'success'),
                    TextEntry::make('warranty.ends_at')->label(__('admin.resources.warranty.one'))->dateTime('Y-m-d', Clock::TZ)->placeholder('—'),
                ]),
            ]),
            Section::make(__('admin.resources.part.many'))->collapsible()->schema([
                RepeatableEntry::make('parts')->hiddenLabel()->placeholder('—')->columns(4)->schema([
                    TextEntry::make('part.name')->label(__('admin.fields.part')),
                    TextEntry::make('quantity')->label(__('admin.fields.quantity')),
                    TextEntry::make('unit_price')->label(__('admin.fields.unit_price'))->formatStateUsing(fn ($state) => Money::format($state)),
                    TextEntry::make('line_total')->label(__('admin.fields.total'))->state(fn (TicketPart $record) => Money::format($record->lineTotal())),
                ]),
            ]),
            Section::make(__('admin.fields.photos'))->collapsible()->schema([
                ViewEntry::make('photos')->hiddenLabel()->view('filament.tickets.photos')
                    ->state(fn (Ticket $record) => $record->photos->map(fn (TicketPhoto $p) => ['url' => $p->url(), 'stage' => $p->stage->label(), 'caption' => $p->caption])->all()),
                ViewEntry::make('signature')->label(__('admin.fields.signature'))->view('filament.tickets.signature')
                    ->state(fn (Ticket $record) => $record->signature_path ? route('signature.show', $record) : null),
            ]),
            Section::make(__('siyanati.track.timeline'))->columnSpanFull()->collapsible()->schema([
                RepeatableEntry::make('events')->hiddenLabel()->columns(['default' => 2, 'md' => 4])->schema([
                    TextEntry::make('status')->label(__('admin.fields.status'))->badge(),
                    TextEntry::make('created_at')->label(__('admin.fields.created_at'))->dateTime('Y-m-d H:i', Clock::TZ),
                    TextEntry::make('actor_name')->label(__('admin.fields.by'))
                        ->state(fn (TicketEvent $record) => $record->actor === 'customer' ? __('admin.fields.customer') : ($record->user?->name ?? '—')),
                    TextEntry::make('note')->label(__('admin.fields.note'))->placeholder('—')
                        ->suffix(fn (TicketEvent $record) => $record->is_public ? '' : ' 🔒'),
                ]),
            ]),
        ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListTickets::route('/'),
            'view' => ViewTicket::route('/{record}'),
            'edit' => EditTicket::route('/{record}/edit'),
        ];
    }
}
