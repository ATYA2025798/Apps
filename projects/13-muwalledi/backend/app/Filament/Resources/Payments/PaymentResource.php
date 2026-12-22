<?php

namespace App\Filament\Resources\Payments;

use App\Actions\Ledger\ReversePayment;
use App\Enums\PaymentMethod;
use App\Exceptions\BusinessRuleException;
use App\Filament\Concerns\LocalizedResource;
use App\Filament\Resources\Lines\LineResource;
use App\Filament\Resources\Payments\Pages\ListPayments;
use App\Filament\Support\Fmt;
use App\Models\Payment;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\Summarizers\Sum;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

/** Append-only payments (from the collector app or recorded on the subscriber page). Arabic PDF receipt per payment. */
class PaymentResource extends Resource
{
    use LocalizedResource;

    protected static ?string $model = Payment::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBanknotes;

    protected static ?int $navigationSort = 3;

    protected static function labelKey(): string
    {
        return 'payment';
    }

    protected static function groupKey(): string
    {
        return 'daily';
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('paid_at', 'desc')
            ->modifyQueryUsing(fn ($query) => $query->with(['subscriber', 'collector', 'recorder']))
            ->columns([
                TextColumn::make('receipt_no')->label(__('admin.fields.receipt_no'))->searchable()
                    ->color(fn (Payment $p) => $p->reversed_at ? 'danger' : null)
                    ->description(fn (Payment $p) => $p->reversed_at ? __('admin.messages.reversed', ['reason' => $p->reversal_reason]) : null),
                TextColumn::make('paid_at')->label(__('admin.fields.paid_at'))->formatStateUsing(fn (Payment $record) => Fmt::local($record->paid_at))->sortable(),
                TextColumn::make('subscriber.name')->label(__('admin.fields.subscriber'))->searchable()
                    ->description(fn (Payment $p) => $p->subscriber?->account_no),
                TextColumn::make('amount_minor')->label(__('admin.fields.amount'))->formatStateUsing(fn ($state) => Fmt::money($state))
                    ->description(fn (Payment $p) => $p->received_currency !== $p->currency ? Fmt::money($p->received_amount_minor, $p->received_currency).' × '.$p->exchange_rate : null)
                    ->summarize(Sum::make()->label('')->query(fn ($query) => $query->whereNull('reversed_at'))->formatStateUsing(fn ($state) => Fmt::money((int) $state))),
                TextColumn::make('method')->label(__('admin.fields.method')),
                TextColumn::make('collector.name')->label(__('admin.fields.collector'))->placeholder(fn (Payment $p) => $p->recorder?->name ?? '-'),
                TextColumn::make('reference')->label(__('admin.fields.reference'))->placeholder('-')->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('method')->label(__('admin.fields.method'))->options(PaymentMethod::class),
                SelectFilter::make('collector_id')->label(__('admin.fields.collector'))->options(fn () => LineResource::collectorOptions()),
                Filter::make('this_week')->label(__('admin.filters.last_7_days'))->query(fn (Builder $query) => $query->where('paid_at', '>=', now()->subDays(7))),
            ])
            ->recordActions([
                Action::make('pdf')->label(__('admin.actions.receipt_pdf'))->icon(Heroicon::OutlinedPrinter)->color('gray')->iconButton()->tooltip(__('admin.actions.receipt_pdf'))
                    ->url(fn (Payment $record) => route('docs.payment', $record), true),
                Action::make('reverse')->label(__('admin.actions.reverse_payment'))->icon(Heroicon::OutlinedArrowUturnLeft)->color('danger')->iconButton()->tooltip(__('admin.actions.reverse_payment'))
                    ->visible(fn (Payment $record) => auth()->user()->isAdmin() && ! $record->reversed_at)
                    ->requiresConfirmation()
                    ->modalHeading(fn (Payment $record) => __('admin.messages.reverse_heading', ['receipt' => $record->receipt_no, 'amount' => Fmt::money($record->amount_minor)]))
                    ->modalDescription(__('admin.messages.reverse_body'))
                    ->modalSubmitActionLabel(__('admin.actions.reverse_yes'))->modalCancelActionLabel(__('admin.actions.back'))
                    ->schema([TextInput::make('reason')->label(__('admin.fields.reason'))->required()->maxLength(150)])
                    ->action(function (Payment $record, array $data) {
                        try {
                            app(ReversePayment::class)->handle($record, $data['reason'], auth()->user());
                            Notification::make()->success()->title(__('admin.messages.reverse_done'))->send();
                        } catch (BusinessRuleException $e) {
                            Notification::make()->danger()->title($e->getMessage())->send();
                        }
                    }),
            ]);
    }

    public static function canCreate(): bool
    {
        return false; // recorded from the subscriber page so it is always tied to an account
    }

    public static function getPages(): array
    {
        return ['index' => ListPayments::route('/')];
    }
}
