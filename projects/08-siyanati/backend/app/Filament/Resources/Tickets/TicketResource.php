<?php

namespace App\Filament\Resources\Tickets;

use App\Enums\LockType;
use App\Enums\TicketPriority;
use App\Enums\TicketStatus;
use App\Filament\Concerns\LocalizedResource;
use App\Filament\Concerns\ScopesToUser;
use App\Filament\Pages\IntakeWizard;
use App\Filament\Resources\Tickets\Pages\EditTicket;
use App\Filament\Resources\Tickets\Pages\ListTickets;
use App\Filament\Resources\Tickets\Pages\ViewTicket;
use App\Filament\Support\MoneyInput;
use App\Models\Ticket;
use App\Models\User;
use App\Support\Clock;
use App\Support\Money;
use BackedEnum;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Infolists\Components\ViewEntry;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Utilities\Get;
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
            // Typed wrong at intake, or the customer gave the code later by phone. The current code is never shown here.
            Select::make('lock_type')->label(__('admin.fields.lock_type'))->options(LockType::class)->required()->live(),
            TextInput::make('lock_code')->label(__('admin.fields.new_lock_code'))->password()->revealable()->maxLength(64)
                ->extraInputAttributes(['dir' => 'ltr', 'autocomplete' => 'off'])->helperText(__('admin.fields.keep_lock_code'))
                ->visible(fn (Get $get) => IntakeWizard::hasLock($get('lock_type')))
                ->required(fn (Get $get, Ticket $record) => IntakeWizard::hasLock($get('lock_type')) && ! $record->hasLockCode())
                ->dehydrated(fn (?string $state) => filled($state)),
            MoneyInput::make('estimate'),
            // Money already taken: only the owner corrects it, and the change is written on the timeline.
            MoneyInput::make('deposit')->visible(fn () => auth()->user()->isOwner()),
        ])->columns(3);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->modifyQueryUsing(fn (Builder $query) => $query->with(['customer', 'device', 'technician', 'invoice']))
            ->columns([
                TextColumn::make('number')->label(__('admin.fields.number'))->searchable()->sortable()
                    ->extraAttributes(['dir' => 'ltr', 'class' => 'ui-name']),
                TextColumn::make('customer.name')->label(__('admin.fields.customer'))->description(fn (Ticket $record) => $record->customer?->phone)
                    ->searchable(query: fn (Builder $query, string $search) => $query->whereHas('customer', fn ($c) => $c->where('name', 'like', "%{$search}%")->orWhere('phone', 'like', "%{$search}%"))),
                TextColumn::make('device.model')->label(__('admin.fields.device'))->formatStateUsing(fn (Ticket $record) => $record->device?->title())
                    ->description(fn (Ticket $record) => $record->device?->imei)
                    ->searchable(query: fn (Builder $query, string $search) => $query->whereHas('device', fn ($d) => $d->where('model', 'like', "%{$search}%")->orWhere('brand', 'like', "%{$search}%")->orWhere('imei', 'like', "%{$search}%"))),
                TextColumn::make('status')->label(__('admin.fields.status'))->badge()->sortable(),
                TextColumn::make('priority')->label(__('admin.fields.priority'))->badge()->sortable(),
                TextColumn::make('technician.name')->label(__('admin.fields.technician'))->placeholder(__('admin.kanban.nobody')),
                IconColumn::make('warranty_claim_of')->label(__('admin.fields.under_warranty'))->boolean()
                    ->state(fn (Ticket $record) => $record->warranty_claim_of !== null)->trueIcon(Heroicon::OutlinedShieldCheck)->falseIcon('')->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('due_at')->label(__('admin.fields.due_at'))->dateTime('Y-m-d H:i', Clock::TZ)->sortable()
                    ->color(fn (Ticket $record) => $record->isOverdue() ? 'danger' : null),
                TextColumn::make('invoice.remaining')->label(__('admin.fields.remaining'))->formatStateUsing(fn ($state) => Money::format($state))
                    ->placeholder(__('admin.fields.not_yet'))->toggleable(isToggledHiddenByDefault: true),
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
                    ->whereNotIn('status', TicketStatus::pickupValues())->where('due_at', '<', now())),
            ])
            ->recordActions([]);
    }

    /** The whole job on one page, laid out in the view: what is wrong, what was found, what it costs, what happened. */
    public static function infolist(Schema $schema): Schema
    {
        return $schema->components([
            ViewEntry::make('job')->hiddenLabel()->columnSpanFull()->view('filament.tickets.job')
                ->state(fn (Ticket $record) => $record->loadMissing(['customer', 'device', 'technician', 'receiver', 'latestQuote', 'invoice', 'warranty', 'warrantyClaim.ticket', 'parts.part', 'photos', 'events.user'])),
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
