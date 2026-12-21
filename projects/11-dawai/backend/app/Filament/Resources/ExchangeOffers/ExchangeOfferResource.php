<?php

namespace App\Filament\Resources\ExchangeOffers;

use App\Actions\Exchange\CloseOffer;
use App\Actions\Exchange\TransferFlow;
use App\Enums\OfferReason;
use App\Enums\OfferStatus;
use App\Exceptions\BusinessRuleException;
use App\Filament\Concerns\LocalizedResource;
use App\Filament\Resources\ExchangeOffers\Pages\ListExchangeOffers;
use App\Filament\Support\Fmt;
use App\Models\ExchangeOffer;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

/**
 * Exchange board. Everyone in the network sees open offers; an owner manages their own offers and requests
 * other pharmacies' offers. New offers are created from a batch row (Batches → "offer for exchange").
 */
class ExchangeOfferResource extends Resource
{
    use LocalizedResource;

    protected static ?string $model = ExchangeOffer::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedArrowsRightLeft;

    protected static ?int $navigationSort = 1;

    protected static function labelKey(): string
    {
        return 'exchange_offer';
    }

    protected static function groupKey(): string
    {
        return 'exchange';
    }

    public static function canCreate(): bool
    {
        return false;
    }

    /** Admin sees everything; an owner sees what is open on the board plus all of their own offers (any status). */
    public static function getEloquentQuery(): Builder
    {
        $query = parent::getEloquentQuery();
        $user = auth()->user();
        if ($user?->isAdmin()) {
            return $query;
        }

        return $query->where(fn (Builder $q) => $q->where('pharmacy_id', $user?->pharmacy_id ?? 0)
            ->orWhere(fn (Builder $open) => $open->openOnBoard()));
    }

    public static function table(Table $table): Table
    {
        $me = auth()->user();

        return $table
            ->defaultSort('id', 'desc')
            ->modifyQueryUsing(fn (Builder $query) => $query->with(['pharmacy', 'batch.medicine'])
                ->withCount(['requests as pending_count' => fn (Builder $r) => $r->where('status', 'requested')]))
            ->columns([
                TextColumn::make('batch.medicine.name_ar')->label(__('admin.resources.medicine.one'))->weight('bold')
                    ->formatStateUsing(fn (ExchangeOffer $r) => $r->batch?->medicine?->displayName())
                    ->searchable(query: fn (Builder $query, string $search) => $query->whereHas('batch.medicine', fn (Builder $m) => $m->search($search))),
                TextColumn::make('pharmacy.name')->label(__('admin.resources.pharmacy.one'))
                    ->description(fn (ExchangeOffer $r) => $r->pharmacy?->district),
                TextColumn::make('batch.batch_no')->label(__('admin.fields.batch_no'))->fontFamily('mono'),
                TextColumn::make('batch.expiry_date')->label(__('admin.fields.expiry_date'))->badge()
                    ->formatStateUsing(fn (ExchangeOffer $r) => Fmt::expiry($r->batch?->expiry_date))->color(fn (ExchangeOffer $r) => Fmt::bandColor($r->batch?->expiry_date)),
                TextColumn::make('quantity')->label(__('admin.fields.offered_qty')),
                TextColumn::make('price_minor')->label(__('admin.fields.offer_price'))->formatStateUsing(fn ($state) => Fmt::money($state)),
                TextColumn::make('reason')->label(__('admin.fields.reason'))->badge(),
                TextColumn::make('status')->label(__('admin.fields.status'))->badge(),
                TextColumn::make('expires_on')->label(__('admin.fields.offer_ends'))->date('Y-m-d')->toggleable(),
                TextColumn::make('pending_count')->label(__('admin.fields.pending_requests'))->badge()->color(fn ($state) => $state ? 'warning' : 'gray'),
            ])
            ->filters([
                TernaryFilter::make('mine')->label(__('admin.filters.my_offers'))->visible((bool) $me?->isStaff())
                    ->queries(true: fn (Builder $query) => $query->where('pharmacy_id', $me?->pharmacy_id), false: fn (Builder $query) => $query->where('pharmacy_id', '!=', $me?->pharmacy_id)),
                SelectFilter::make('status')->label(__('admin.fields.status'))->options(OfferStatus::class)->default(OfferStatus::Open->value),
                SelectFilter::make('reason')->label(__('admin.fields.reason'))->options(OfferReason::class),
            ])
            ->recordActions([
                Action::make('request')->label(__('admin.actions.request_transfer'))->icon(Heroicon::OutlinedShoppingCart)
                    ->visible(fn (ExchangeOffer $r) => (bool) auth()->user()?->can('request', $r) && $r->status === OfferStatus::Open)
                    ->schema(fn (ExchangeOffer $r) => [
                        TextInput::make('quantity')->label(__('admin.fields.quantity'))->required()->integer()->minValue(1)->maxValue($r->quantity),
                        TextInput::make('note')->label(__('admin.fields.notes'))->maxLength(500),
                    ])
                    ->action(function (ExchangeOffer $record, array $data) {
                        try {
                            app(TransferFlow::class)->request(auth()->user(), $record, (int) $data['quantity'], $data['note'] ?? null);
                            Notification::make()->success()->title(__('admin.messages.request_sent'))->send();
                        } catch (BusinessRuleException $e) {
                            Notification::make()->danger()->title($e->getMessage())->send();
                        }
                    }),
                Action::make('close')->label(__('admin.actions.close_offer'))->icon(Heroicon::OutlinedXCircle)->color('danger')->requiresConfirmation()
                    ->visible(fn (ExchangeOffer $r) => (bool) auth()->user()?->can('update', $r) && $r->status !== OfferStatus::Closed)
                    ->action(function (ExchangeOffer $record) {
                        app(CloseOffer::class)->handle(auth()->user(), $record);
                        Notification::make()->success()->title(__('admin.messages.saved'))->send();
                    }),
            ]);
    }

    public static function getPages(): array
    {
        return ['index' => ListExchangeOffers::route('/')];
    }
}
