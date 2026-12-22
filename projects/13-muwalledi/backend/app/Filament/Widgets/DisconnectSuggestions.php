<?php

namespace App\Filament\Widgets;

use App\Actions\Service\CreateServiceOrder;
use App\Actions\Service\SuggestDisconnections;
use App\Enums\ServiceOrderType;
use App\Exceptions\BusinessRuleException;
use App\Filament\Resources\Subscribers\SubscriberResource;
use App\Filament\Support\Fmt;
use App\Models\Subscriber;
use Filament\Actions\Action;
use Filament\Actions\BulkAction;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;
use Illuminate\Support\Collection;

/** Spec §3 «القطع»: suggestions from the rule; the owner approves each one (creates a disconnect order). */
class DisconnectSuggestions extends TableWidget
{
    protected static ?int $sort = 6;

    protected int|string|array $columnSpan = 'full';

    public static function canView(): bool
    {
        return (bool) auth()->user()?->isStaff();
    }

    public function table(Table $table): Table
    {
        $s = app(SuggestDisconnections::class);

        return $table
            ->heading(fn () => __('admin.widgets.disconnect_n', ['n' => $s->query()->count()]))
            ->description(__('admin.widgets.disconnect_desc'))
            ->query($s->query()->with('line'))
            ->defaultSort('balance_minor', 'desc')
            ->paginated([5, 10, 25])
            ->columns([
                TextColumn::make('account_no')->label(__('admin.fields.account_no')),
                TextColumn::make('name')->label(__('admin.fields.name'))->extraAttributes(['class' => 'mw-name'])->url(fn (Subscriber $r) => SubscriberResource::getUrl('view', ['record' => $r])),
                TextColumn::make('line.name')->label(__('admin.fields.line')),
                TextColumn::make('balance_minor')->label(__('admin.fields.balance'))->sortable()->color('danger')->weight('semibold')
                    ->formatStateUsing(fn ($state) => Fmt::money((int) $state)),
                TextColumn::make('reason')->label(__('admin.fields.reason'))->state(fn (Subscriber $r) => $s->reason($r))->wrap(),
            ])
            ->recordActions([
                Action::make('approve')->label(__('admin.actions.approve_disconnect'))->icon(Heroicon::OutlinedNoSymbol)->color('danger')
                    ->visible(fn () => auth()->user()->isAdmin())->requiresConfirmation()
                    ->action(function (Subscriber $record) use ($s) {
                        try {
                            app(CreateServiceOrder::class)->handle($record, ServiceOrderType::Disconnect, auth()->user(), $s->reason($record));
                            Notification::make()->success()->title(__('admin.messages.order_created'))->send();
                        } catch (BusinessRuleException $e) {
                            Notification::make()->danger()->title($e->getMessage())->send();
                        }
                    }),
            ])
            ->toolbarActions([
                BulkAction::make('approve_all')->label(__('admin.actions.approve_disconnect'))->color('danger')->requiresConfirmation()
                    ->visible(fn () => auth()->user()->isAdmin())
                    ->action(function (Collection $records) use ($s) {
                        foreach ($records as $r) {
                            app(CreateServiceOrder::class)->handle($r, ServiceOrderType::Disconnect, auth()->user(), $s->reason($r));
                        }
                        Notification::make()->success()->title(__('admin.messages.order_created'))->send();
                    }),
            ]);
    }
}
