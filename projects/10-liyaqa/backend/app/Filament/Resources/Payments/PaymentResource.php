<?php

namespace App\Filament\Resources\Payments;

use App\Enums\Currency;
use App\Enums\PaymentMethod;
use App\Filament\Concerns\LocalizedResource;
use App\Filament\Resources\Payments\Pages\ManagePayments;
use App\Filament\Support\Fmt;
use App\Filament\Support\SubscriptionActions;
use App\Models\Payment;
use App\Support\Clock;
use BackedEnum;
use Filament\Forms\Components\DatePicker;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\Summarizers\Sum;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

/** Payments are recorded from a subscription ("تسجيل دفعة"); this screen lists them with the Arabic receipt PDF. */
class PaymentResource extends Resource
{
    use LocalizedResource;

    protected static ?string $model = Payment::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBanknotes;

    protected static ?int $navigationSort = 4;

    protected static function labelKey(): string
    {
        return 'payment';
    }

    protected static function groupKey(): string
    {
        return 'members';
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('paid_at', 'desc')
            ->modifyQueryUsing(fn (Builder $query) => $query->with(['subscription.member', 'subscription.plan', 'receiver']))
            ->columns([
                TextColumn::make('receipt_no')->label(__('admin.fields.receipt_no'))->searchable(),
                TextColumn::make('paid_at')->label(__('admin.fields.paid_at'))->sortable()->formatStateUsing(fn (Payment $r) => Fmt::local($r->paid_at)),
                TextColumn::make('subscription.member.name')->label(__('admin.fields.member'))->searchable()->extraAttributes(['class' => 'ui-name']),
                TextColumn::make('subscription.plan.name')->label(__('admin.fields.plan')),
                TextColumn::make('amount_minor')->label(__('admin.fields.amount'))->formatStateUsing(fn (Payment $r) => Fmt::money($r->amount_minor, $r->currency)),
                TextColumn::make('amount_ils_minor')->label(__('admin.fields.amount_ils'))
                    ->formatStateUsing(fn ($state) => Fmt::money((int) $state, Currency::ILS))
                    ->summarize(Sum::make()->formatStateUsing(fn ($state) => Fmt::money((int) $state, Currency::ILS))),
                TextColumn::make('method')->label(__('admin.fields.method'))->badge(),
                TextColumn::make('receiver.name')->label(__('admin.fields.received_by'))->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('method')->label(__('admin.fields.method'))->options(PaymentMethod::class),
                SelectFilter::make('currency')->label(__('admin.fields.currency'))->options(Currency::class),
                Filter::make('period')->schema([
                    DatePicker::make('from')->label(__('admin.fields.from_date'))->native(false),
                    DatePicker::make('to')->label(__('admin.fields.to_date'))->native(false),
                ])->query(fn (Builder $query, array $data) => $query
                    ->when($data['from'] ?? null, fn ($w, $d) => $w->where('paid_at', '>=', Clock::dayRange(substr($d, 0, 10))[0]))
                    ->when($data['to'] ?? null, fn ($w, $d) => $w->where('paid_at', '<=', Clock::dayRange(substr($d, 0, 10))[1]))),
            ])
            ->recordActions([SubscriptionActions::receipt(), SubscriptionActions::voidPayment()]);
    }

    public static function getPages(): array
    {
        return ['index' => ManagePayments::route('/')];
    }
}
