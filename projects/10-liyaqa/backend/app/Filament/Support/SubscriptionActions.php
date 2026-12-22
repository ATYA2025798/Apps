<?php

namespace App\Filament\Support;

use App\Actions\Payments\RecordPayment;
use App\Actions\Payments\VoidPayment;
use App\Actions\Subscriptions\CancelSubscription;
use App\Actions\Subscriptions\EndFreeze;
use App\Actions\Subscriptions\FreezeSubscription;
use App\Actions\Subscriptions\SubscribeMember;
use App\Enums\Currency;
use App\Enums\PaymentMethod;
use App\Enums\SubscriptionStatus;
use App\Exceptions\BusinessRuleException;
use App\Models\Member;
use App\Models\Payment;
use App\Models\Plan;
use App\Models\Setting;
use App\Models\Subscription;
use App\Services\Pdf\ReceiptPdf;
use App\Support\Clock;
use App\Support\Money;
use Filament\Actions\Action;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Support\Exceptions\Halt;
use Filament\Support\Icons\Heroicon;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** Dashboard actions that call the business-rule Actions (shared by Members and Subscriptions screens). */
final class SubscriptionActions
{
    /** New subscription / renewal for a member, with an optional first payment. */
    public static function subscribe(?callable $member = null): Action
    {
        $resolve = $member ?? fn ($record) => $record instanceof Member ? $record : $record->member;

        return Action::make('subscribe')->label(__('admin.actions.subscribe'))->icon(Heroicon::OutlinedPlusCircle)->color('primary')
            ->authorize(fn () => auth()->user()->can('create', Subscription::class))
            ->modalDescription(fn ($record) => __('admin.messages.next_start', ['date' => SubscribeMember::nextStartDate($resolve($record))]))
            ->schema([
                Select::make('plan_id')->label(__('admin.fields.plan'))->required()->live()
                    ->options(fn () => Plan::query()->where('is_active', true)->get()->mapWithKeys(fn (Plan $p) => [$p->id => $p->name.'، '.Fmt::money($p->price_minor, $p->currency)])),
                TextInput::make('discount')->label(__('admin.fields.discount'))->numeric()->minValue(0)->default(0)
                    ->suffix(fn (Get $get) => Plan::find($get('plan_id'))?->currency->value),
                TextInput::make('pay_now')->label(__('admin.fields.pay_now'))->numeric()->minValue(0)
                    ->suffix(fn (Get $get) => Plan::find($get('plan_id'))?->currency->value),
                Select::make('method')->label(__('admin.fields.method'))->options(PaymentMethod::class)->default(PaymentMethod::Cash->value),
                TextInput::make('notes')->label(__('admin.fields.notes'))->maxLength(500),
            ])
            ->action(function (array $data, $record) use ($resolve) {
                $plan = Plan::findOrFail($data['plan_id']);
                $due = $plan->price_minor - Money::parse((string) ($data['discount'] ?: 0), $plan->currency);
                if ($due >= 0 && Money::parse((string) ($data['pay_now'] ?? 0 ?: 0), $plan->currency) > $due) {
                    Notification::make()->title(__('liyaqa.errors.above_balance', ['left' => Fmt::money($due, $plan->currency)]))->danger()->send();
                    throw new Halt;
                }
                $sub = self::run(fn () => app(SubscribeMember::class)->handle($resolve($record), $plan, auth()->user(),
                    Money::parse((string) ($data['discount'] ?: 0), $plan->currency), null, $data['notes'] ?? null));
                if (! $sub) {
                    return;
                }
                if ((float) ($data['pay_now'] ?? 0) > 0) {
                    self::run(fn () => app(RecordPayment::class)->handle($sub, Money::parse((string) $data['pay_now'], $plan->currency),
                        $plan->currency, self::enum(PaymentMethod::class, $data['method'] ?? 'cash'), auth()->user()));
                }
                Notification::make()->title(__('admin.messages.subscribed', ['start' => $sub->start_date, 'end' => $sub->end_date]))->success()->send();
            });
    }

    public static function freeze(): Action
    {
        return Action::make('freeze')->label(__('admin.actions.freeze'))->icon(Heroicon::OutlinedPause)->color('info')
            ->visible(fn (Subscription $record) => in_array($record->status, [SubscriptionStatus::Active, SubscriptionStatus::Frozen], true)
                && $record->end_date >= Clock::today() && auth()->user()->can('update', $record))
            ->modalDescription(fn (Subscription $record) => __('admin.fields.freeze_help', ['n' => $record->freezeDaysAvailable()]))
            ->schema([
                DatePicker::make('from_date')->label(__('admin.fields.from_date'))->required()->default(Clock::today())->native(false),
                DatePicker::make('to_date')->label(__('admin.fields.to_date'))->required()->native(false)->afterOrEqual('from_date'),
                TextInput::make('reason')->label(__('admin.fields.reason'))->required()->maxLength(255),
            ])
            ->action(function (array $data, Subscription $record) {
                $f = self::run(fn () => app(FreezeSubscription::class)->handle($record, substr($data['from_date'], 0, 10), substr($data['to_date'], 0, 10), $data['reason'], auth()->user()));
                if ($f) {
                    Notification::make()->title(__('admin.messages.frozen', ['end' => $record->refresh()->end_date]))->success()->send();
                }
            });
    }

    /** Back earlier than planned: the unused frozen days return to the member. */
    public static function endFreeze(): Action
    {
        return Action::make('end_freeze')->label(__('admin.actions.end_freeze'))->icon(Heroicon::OutlinedPlay)->color('success')
            ->visible(fn (Subscription $record) => $record->status !== SubscriptionStatus::Cancelled && EndFreeze::current($record) !== null && auth()->user()->can('update', $record))
            ->requiresConfirmation()
            ->modalDescription(function (Subscription $record) {
                $back = ($f = EndFreeze::current($record)) ? EndFreeze::unusedDays($f) : 0;

                return __('admin.messages.end_freeze_desc', ['n' => $back, 'end' => Clock::addDays($record->end_date, -$back)]);
            })
            ->action(function (Subscription $record) {
                if ($sub = self::run(fn () => app(EndFreeze::class)->handle($record))) {
                    $record->refresh();
                    Notification::make()->title(__('admin.messages.freeze_ended', ['end' => $sub->end_date]))->success()->send();
                }
            });
    }

    public static function cancel(): Action
    {
        return Action::make('cancel')->label(__('admin.actions.cancel'))->icon(Heroicon::OutlinedXCircle)->color('danger')
            ->visible(fn (Subscription $record) => in_array($record->status, [SubscriptionStatus::Active, SubscriptionStatus::Frozen], true)
                && auth()->user()->can('update', $record))
            ->requiresConfirmation()->modalDescription(fn (Subscription $record) => __('admin.messages.cancel_desc')
                .(($paid = $record->paidMinor()) > 0 ? ' '.__('admin.messages.cancel_paid', ['paid' => Fmt::money($paid, $record->currency)]) : ''))
            ->schema([TextInput::make('reason')->label(__('admin.fields.reason'))->maxLength(200)])
            ->action(function (array $data, Subscription $record) {
                if (self::run(fn () => app(CancelSubscription::class)->handle($record, $data['reason'] ?? null))) {
                    Notification::make()->title(__('admin.messages.cancelled'))->success()->send();
                }
            });
    }

    public static function addPayment(): Action
    {
        return Action::make('add_payment')->label(__('admin.actions.add_payment'))->icon(Heroicon::OutlinedBanknotes)->color('success')
            ->visible(fn (Subscription $record) => $record->status !== SubscriptionStatus::Cancelled && auth()->user()->can('create', Payment::class))
            ->fillForm(fn (Subscription $record) => [
                'currency' => $record->currency->value,
                'amount' => max(0, $record->balanceMinor()) / $record->currency->minorUnit(),
                'method' => PaymentMethod::Cash->value,
            ])
            ->schema([
                TextInput::make('amount')->label(__('admin.fields.amount'))->numeric()->required()->minValue(0.01),
                Select::make('currency')->label(__('admin.fields.currency'))->options(Currency::class)->required()->live(),
                TextInput::make('rate')->label(__('admin.fields.rate_to_ils'))->regex('/^\d+(\.\d{1,6})?$/')
                    ->visible(fn (Get $get) => self::foreign($get('currency')))
                    ->placeholder(fn (Get $get) => self::foreign($get('currency')) ? Setting::get(strtolower(self::enum(Currency::class, $get('currency'))->value).'_to_ils') : null),
                Select::make('method')->label(__('admin.fields.method'))->options(PaymentMethod::class)->required(),
                TextInput::make('notes')->label(__('admin.fields.notes'))->maxLength(255),
            ])
            ->action(function (array $data, Subscription $record) {
                $currency = self::enum(Currency::class, $data['currency']);
                $p = self::run(fn () => app(RecordPayment::class)->handle($record, Money::parse((string) $data['amount'], $currency), $currency,
                    self::enum(PaymentMethod::class, $data['method']), auth()->user(), ($data['rate'] ?? null) ?: null, null, $data['notes'] ?? null));
                if ($p) {
                    Notification::make()->title(__('admin.messages.payment_recorded', ['no' => $p->receipt_no]))->success()->send();
                }
            });
    }

    public static function whatsapp(): Action
    {
        return Action::make('whatsapp')->label(__('admin.actions.whatsapp'))->icon(Heroicon::OutlinedChatBubbleLeftEllipsis)->color('success')
            ->visible(fn (Subscription $record) => $record->status === SubscriptionStatus::Active && $record->end_date >= Clock::today())
            ->url(fn (Subscription $record) => route('remind', $record), shouldOpenInNewTab: true);   // notes the time, then opens WhatsApp
    }

    /** Owner only (PaymentPolicy::delete). */
    public static function voidPayment(): Action
    {
        return Action::make('void')->label(__('admin.actions.void_payment'))->icon(Heroicon::OutlinedXCircle)->color('danger')
            ->visible(fn (Payment $record) => auth()->user()->can('delete', $record))
            ->requiresConfirmation()->modalDescription(__('admin.messages.void_desc'))
            ->schema([TextInput::make('reason')->label(__('admin.fields.reason'))->required()->maxLength(150)])
            ->action(function (array $data, Payment $record) {
                self::run(function () use ($record, $data) {
                    app(VoidPayment::class)->handle($record, $data['reason']);
                    Notification::make()->title(__('admin.messages.payment_voided', ['no' => $record->receipt_no]))->success()->send();
                });
            });
    }

    public static function receipt(): Action
    {
        return Action::make('receipt')->label(__('admin.actions.receipt'))->icon(Heroicon::OutlinedDocumentText)
            ->authorize(fn (Payment $record) => auth()->user()->can('view', $record))
            ->action(fn (Payment $record) => self::download($record));
    }

    public static function download(Payment $payment): StreamedResponse
    {
        $pdf = app(ReceiptPdf::class)->render($payment);

        return response()->streamDownload(fn () => print ($pdf), 'receipt-'.$payment->receipt_no.'.pdf', ['Content-Type' => 'application/pdf']);
    }

    /**
     * Filament selects bound to enum options may hand back the enum itself or its value.
     *
     * @template T of \BackedEnum
     *
     * @param  class-string<T>  $enum
     * @return T
     */
    private static function enum(string $enum, mixed $value): \BackedEnum
    {
        return $value instanceof $enum ? $value : $enum::from($value);
    }

    private static function foreign(mixed $currency): bool
    {
        return $currency !== null && $currency !== '' && self::enum(Currency::class, $currency) !== Currency::ILS;
    }

    /** Run a business action; show its rule violation as a danger notification instead of a crash. */
    private static function run(callable $fn): mixed
    {
        try {
            return $fn();
        } catch (BusinessRuleException $e) {
            Notification::make()->title($e->getMessage())->danger()->send();

            return null;
        }
    }
}
