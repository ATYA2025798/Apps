<?php

namespace App\Filament\Resources\Payments;

use App\Enums\PaymentMethod;
use App\Filament\Concerns\LocalizedResource;
use App\Filament\Resources\Lines\LineResource;
use App\Filament\Resources\Payments\Pages\ListPayments;
use App\Filament\Support\Fmt;
use App\Models\Payment;
use BackedEnum;
use Filament\Actions\Action;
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
                TextColumn::make('receipt_no')->label(__('admin.fields.receipt_no'))->searchable(),
                TextColumn::make('paid_at')->label(__('admin.fields.paid_at'))->formatStateUsing(fn (Payment $record) => Fmt::local($record->paid_at))->sortable(),
                TextColumn::make('subscriber.name')->label(__('admin.fields.subscriber'))->searchable()
                    ->description(fn (Payment $p) => $p->subscriber?->account_no),
                TextColumn::make('amount_minor')->label(__('admin.fields.amount'))->formatStateUsing(fn ($state) => Fmt::money($state))
                    ->description(fn (Payment $p) => $p->received_currency !== $p->currency ? Fmt::money($p->received_amount_minor, $p->received_currency).' × '.$p->exchange_rate : null)
                    ->summarize(Sum::make()->label('')->formatStateUsing(fn ($state) => Fmt::money((int) $state))),
                TextColumn::make('method')->label(__('admin.fields.method'))->badge(),
                TextColumn::make('collector.name')->label(__('admin.fields.collector'))->placeholder(fn (Payment $p) => $p->recorder?->name ?? '-'),
                TextColumn::make('reference')->label(__('admin.fields.reference'))->placeholder('-')->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('method')->label(__('admin.fields.method'))->options(PaymentMethod::class),
                SelectFilter::make('collector_id')->label(__('admin.fields.collector'))->options(fn () => LineResource::collectorOptions()),
                Filter::make('this_week')->label(__('admin.filters.last_7_days'))->query(fn (Builder $query) => $query->where('paid_at', '>=', now()->subDays(7))),
            ])
            ->recordActions([
                Action::make('pdf')->label(__('admin.actions.receipt_pdf'))->icon(Heroicon::OutlinedPrinter)->color('gray')
                    ->url(fn (Payment $record) => route('docs.payment', $record), true),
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
