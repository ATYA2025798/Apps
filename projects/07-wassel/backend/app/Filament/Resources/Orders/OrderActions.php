<?php

namespace App\Filament\Resources\Orders;

use App\Actions\Orders\AssignOrder;
use App\Actions\Orders\CancelOrder;
use App\Actions\Orders\ReturnOrder;
use App\Actions\Orders\UnassignOrder;
use App\Enums\DriverStatus;
use App\Filament\Support\RunsActions;
use App\Messaging\MessagingChannel;
use App\Models\Driver;
use App\Models\Order;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Forms\Components\Select;
use Filament\Support\Icons\Heroicon;

/** Order actions shared by the table, the view page and the dispatch board. */
final class OrderActions
{
    /** @return array<int, string> online drivers, labelled with their load */
    public static function driverOptions(): array
    {
        return Driver::query()->active()->where('status', '!=', DriverStatus::Offline)->withCount('activeOrders')
            ->orderBy('active_orders_count')->orderBy('name')->get()
            ->mapWithKeys(fn (Driver $d) => [$d->id => $d->name.' ('.($d->active_orders_count ? trans_choice('admin.board.carrying_n', $d->active_orders_count) : $d->status->label()).')'])
            ->all();
    }

    public static function assign(): Action
    {
        return Action::make('assign')->label(fn (Order $record) => $record->driver_id && $record->status->value === 'assigned' ? __('admin.actions.reassign') : __('admin.actions.assign'))
            ->icon(Heroicon::OutlinedUserPlus)->color('primary')
            ->visible(fn (Order $record) => auth()->user()->can('assign', $record))
            ->schema([Select::make('driver_id')->label(__('admin.fields.driver'))->options(fn () => self::driverOptions())->required()->searchable()])
            ->action(fn (Order $record, array $data) => RunsActions::run(
                fn () => app(AssignOrder::class)->handle($record, Driver::query()->findOrFail($data['driver_id']), auth()->user()),
                __('admin.notify.assigned'),
            ));
    }

    public static function unassign(): Action
    {
        return Action::make('unassign')->label(__('admin.actions.unassign'))->icon(Heroicon::OutlinedUserMinus)->color('gray')
            ->visible(fn (Order $record) => auth()->user()->isStaff() && $record->status->value === 'assigned')
            ->requiresConfirmation()
            ->action(fn (Order $record) => RunsActions::run(fn () => app(UnassignOrder::class)->handle($record, auth()->user()), __('admin.notify.unassigned')));
    }

    public static function returnToMerchant(): Action
    {
        return Action::make('return')->label(__('admin.actions.return'))->icon(Heroicon::OutlinedArrowUturnLeft)->color('gray')
            ->visible(fn (Order $record) => auth()->user()->can('return', $record))
            ->requiresConfirmation()->modalDescription(__('admin.help.return_fee', ['percent' => config('wassel.return_fee_percent')]))
            ->action(fn (Order $record) => RunsActions::run(fn () => app(ReturnOrder::class)->handle($record, auth()->user(), __('wassel.events.returned_by_staff')), __('admin.notify.returned')));
    }

    /** Send the tracking link to the customer on WhatsApp (wa.me with pre-filled Arabic text). */
    public static function shareTracking(): Action
    {
        return Action::make('share')->label(__('admin.actions.share_tracking'))->icon(Heroicon::OutlinedChatBubbleLeftEllipsis)->color('gray')
            ->visible(fn (Order $record) => ! $record->status->isFinal() && (auth()->user()->isStaff() || auth()->user()->can('view', $record)))
            ->url(fn (Order $record) => app(MessagingChannel::class)->send($record->customer->phone, __('wassel.share_text', [
                'name' => $record->customer->name, 'number' => $record->number, 'merchant' => $record->merchant->name, 'url' => $record->trackingUrl(),
            ], 'ar')), shouldOpenInNewTab: true);
    }

    public static function cancel(): DeleteAction
    {
        return DeleteAction::make()->label(__('admin.actions.cancel_order'))->modalHeading(__('admin.actions.cancel_order'))
            ->using(fn (Order $record) => (bool) RunsActions::run(fn () => app(CancelOrder::class)->handle($record)));
    }

    public static function openTracking(): Action
    {
        return Action::make('tracking')->label(__('admin.actions.open_tracking'))->icon(Heroicon::OutlinedMapPin)->color('gray')
            ->url(fn (Order $record) => $record->trackingUrl(), shouldOpenInNewTab: true);
    }
}
