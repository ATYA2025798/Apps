<?php

namespace App\Filament\Widgets;

use App\Actions\Service\CreateServiceOrder;
use App\Enums\ServiceOrderStatus;
use App\Enums\ServiceOrderType;
use App\Enums\SubscriberStatus;
use App\Exceptions\BusinessRuleException;
use App\Filament\Resources\Subscribers\SubscriberResource;
use App\Filament\Support\Fmt;
use App\Models\LedgerEntry;
use App\Models\Subscriber;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;
use Illuminate\Database\Eloquent\Builder;

/** Spec §3 «الوصل بعد السداد»: cut off, paid in full, and nobody has ordered the reconnection yet. Hidden when empty. */
class ReconnectReady extends TableWidget
{
    protected static ?int $sort = 5;

    protected int|string|array $columnSpan = 'full';

    public static function canView(): bool
    {
        return (bool) auth()->user()?->isStaff() && self::ready()->exists();
    }

    public static function ready(): Builder
    {
        return Subscriber::query()->select('subscribers.*')->withBalance()
            ->where('status', SubscriberStatus::Disconnected->value)
            ->where(LedgerEntry::query()->selectRaw('COALESCE(SUM(amount_minor), 0)')->whereColumn('ledger_entries.subscriber_id', 'subscribers.id'), '<=', 0)
            ->whereDoesntHave('serviceOrders', fn ($q) => $q->where('type', ServiceOrderType::Reconnect->value)
                ->where('status', ServiceOrderStatus::Pending->value));
    }

    public function table(Table $table): Table
    {
        return $table
            ->heading(fn () => __('admin.widgets.reconnect_n', ['n' => self::ready()->count()]))
            ->description(__('admin.widgets.reconnect_desc'))
            ->query(self::ready()->with('line'))
            ->paginated([5, 10, 25])
            ->columns([
                TextColumn::make('account_no')->label(__('admin.fields.account_no')),
                TextColumn::make('name')->label(__('admin.fields.name'))->extraAttributes(['class' => 'mw-name'])
                    ->url(fn (Subscriber $r) => SubscriberResource::getUrl('view', ['record' => $r])),
                TextColumn::make('line.name')->label(__('admin.fields.line')),
                TextColumn::make('balance_minor')->label(__('admin.fields.balance'))->formatStateUsing(fn ($state) => Fmt::money((int) $state)),
            ])
            ->recordActions([
                Action::make('approve')->label(__('admin.actions.approve_reconnect'))->icon(Heroicon::OutlinedBolt)->color('success')
                    ->visible(fn () => auth()->user()->isAdmin())->requiresConfirmation()
                    ->action(function (Subscriber $record) {
                        try {
                            app(CreateServiceOrder::class)->handle($record, ServiceOrderType::Reconnect, auth()->user());
                            Notification::make()->success()->title(__('admin.messages.order_created'))->send();
                        } catch (BusinessRuleException $e) {
                            Notification::make()->danger()->title($e->getMessage())->send();
                        }
                    }),
            ]);
    }
}
