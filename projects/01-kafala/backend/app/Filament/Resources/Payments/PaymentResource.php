<?php

namespace App\Filament\Resources\Payments;

use App\Enums\Currency;
use App\Enums\PaymentMethod;
use App\Enums\SponsorshipStatus;
use App\Filament\Concerns\LocalizedResource;
use App\Filament\Resources\Payments\Pages\CreatePayment;
use App\Filament\Resources\Payments\Pages\ListPayments;
use App\Filament\Support\Fmt;
use App\Models\Delivery;
use App\Models\Payment;
use App\Models\Sponsorship;
use App\Support\Period;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Forms\Components\Checkbox;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class PaymentResource extends Resource
{
    use LocalizedResource;

    protected static ?string $model = Payment::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBanknotes;

    protected static ?int $navigationSort = 3;

    protected static ?string $recordTitleAttribute = 'receipt_number';

    protected static function labelKey(): string
    {
        return 'payment';
    }

    protected static function groupKey(): string
    {
        return 'sponsorships';
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make()->columns(2)->schema([
                Select::make('sponsorship_id')->label(__('admin.fields.sponsorship'))->required()->searchable()->live()
                    ->options(fn () => Sponsorship::query()->with(['orphan', 'sponsor'])
                        ->whereIn('status', [SponsorshipStatus::Active, SponsorshipStatus::Paused])->get()
                        ->mapWithKeys(fn (Sponsorship $s) => [$s->id => $s->sponsor->name.' ← '.$s->orphan->full_name.' ('.$s->formattedAmount().')']))
                    ->afterStateUpdated(function (?string $state, Set $set) {
                        if ($s = Sponsorship::find($state)) {
                            $set('amount', $s->amount_minor / $s->currency->minorUnit());
                            $set('currency', $s->currency->value);
                        }
                    }),
                TextInput::make('period_month')->label(__('admin.fields.period_month'))->required()
                    ->default(Period::currentMonth())->regex('/^\d{4}-(0[1-9]|1[0-2])$/')->placeholder('2026-12')
                    ->extraInputAttributes(['dir' => 'ltr']),
                TextInput::make('amount')->label(__('admin.fields.amount'))->numeric()->minValue(0.01)->required()
                    ->helperText(__('admin.messages.payment_rate_hint')),
                Select::make('currency')->label(__('admin.fields.currency'))->options(Currency::class)->required(),
                DatePicker::make('paid_at')->label(__('admin.fields.paid_at'))->default(now())->maxDate(now())->required(),
                Select::make('method')->label(__('admin.fields.method'))->options(PaymentMethod::class)->required(),
                TextInput::make('reference')->label(__('admin.fields.reference'))->maxLength(255),
                Checkbox::make('amount_confirmed')->label(__('admin.fields.amount_confirmed'))->columnSpanFull()
                    ->visible(fn ($livewire) => $livewire->askAmount ?? false),
                Textarea::make('notes')->label(__('admin.fields.notes'))->columnSpanFull(),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->emptyStateHeading(static::getEmptyStateHeading())->emptyStateDescription(null)
            ->defaultSort('id', 'desc')
            ->columns([
                TextColumn::make('receipt_number')->label(__('admin.fields.receipt_number'))->searchable()->copyable(),
                TextColumn::make('sponsorship.sponsor.name')->label(__('admin.fields.sponsor'))->searchable()->extraAttributes(['class' => 'ui-name']),
                TextColumn::make('sponsorship.orphan.full_name')->label(__('admin.fields.orphan'))->searchable(),
                TextColumn::make('period_month')->label(__('admin.fields.period_month'))->sortable()
                    ->formatStateUsing(fn (string $state) => Period::label($state)),
                TextColumn::make('amount_minor')->label(__('admin.fields.amount'))
                    ->formatStateUsing(fn (Payment $record) => Fmt::money($record->amount_minor, $record->currency)),
                TextColumn::make('exchange_rate')->label(__('admin.fields.exchange_rate'))->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('amount_ils_minor')->label(__('admin.fields.amount_ils'))
                    ->formatStateUsing(fn (Payment $record) => $record->formattedIls()),
                TextColumn::make('paid_at')->label(__('admin.fields.paid_at'))->date()->sortable(),
                TextColumn::make('method')->label(__('admin.fields.method'))->badge()->toggleable(),
            ])
            ->filters([
                Filter::make('due')->label(__('admin.filters.due'))->toggle()
                    ->query(fn (Builder $query) => $query->whereDoesntHave('deliveries', fn (Builder $q) => $q->whereIn('status', Delivery::BLOCKING_STATUSES))),
                SelectFilter::make('period_month')->label(__('admin.fields.period_month'))
                    ->options(fn () => Payment::query()->distinct()->orderByDesc('period_month')->pluck('period_month', 'period_month')->all()),
                SelectFilter::make('currency')->label(__('admin.fields.currency'))->options(Currency::class),
                SelectFilter::make('method')->label(__('admin.fields.method'))->options(PaymentMethod::class),
            ])
            ->recordActions([
                Action::make('receipt')->label(__('admin.actions.receipt'))->icon(Heroicon::OutlinedDocumentArrowDown)
                    ->url(fn (Payment $record) => route('admin.media.receipt', $record))->openUrlInNewTab(),
                DeleteAction::make()->visible(fn () => auth()->user()?->isAdmin())->authorizationTooltip(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListPayments::route('/'),
            'create' => CreatePayment::route('/create'),
        ];
    }
}
