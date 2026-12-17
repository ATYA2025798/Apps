<?php

namespace App\Filament\Pages;

use App\Actions\Orders\AssignOrder;
use App\Actions\Orders\ReturnOrder;
use App\Actions\Orders\UnassignOrder;
use App\Enums\DriverStatus;
use App\Enums\OrderStatus;
use App\Filament\Resources\Orders\OrderResource;
use App\Filament\Support\OrderForm;
use App\Filament\Support\RunsActions;
use App\Models\Driver;
use App\Models\Order;
use App\Support\Clock;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Pages\Page;
use Filament\Support\Enums\Width;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Collection;

/**
 * Spec §5 "Dispatch Board": one column per status + the online drivers. Drag an order card onto a driver to
 * assign it (or use the select on the card). Refreshes on every Reverb "order.changed" event and polls every 15 s.
 */
class DispatchBoard extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedViewColumns;

    protected static ?int $navigationSort = 1;

    protected string $view = 'filament.pages.dispatch-board';

    protected Width|string|null $maxContentWidth = Width::Full;

    public const COLUMNS = ['new', 'assigned', 'picked_up', 'on_the_way', 'failed'];

    public static function getNavigationGroup(): ?string
    {
        return __('admin.nav.operations');
    }

    public static function getNavigationLabel(): string
    {
        return __('admin.board.title');
    }

    public function getTitle(): string
    {
        return __('admin.board.title');
    }

    public static function canAccess(): bool
    {
        return auth()->user()?->isStaff() ?? false;
    }

    public static function getNavigationBadge(): ?string
    {
        $n = Order::query()->where('status', OrderStatus::New)->count();

        return $n ? (string) $n : null;
    }

    protected function getViewData(): array
    {
        $orders = Order::query()->with(['merchant', 'customer', 'address', 'zone', 'driver'])
            ->whereIn('status', self::COLUMNS)->orderBy('created_at')->limit(400)->get();
        $drivers = Driver::query()->active()->where('status', '!=', DriverStatus::Offline)
            ->withCount('activeOrders')->with('openSettlement')->orderBy('status')->orderBy('active_orders_count')->orderBy('name')->get();
        $deliveredToday = Order::query()->where('status', OrderStatus::Delivered)->where('delivered_at', '>=', Clock::at(Clock::today(), '00:00'))->count();

        return [
            'columns' => collect(self::COLUMNS)->mapWithKeys(fn (string $s) => [$s => $orders->where('status', OrderStatus::from($s))->values()]),
            'drivers' => $drivers,
            'offline' => Driver::query()->active()->where('status', DriverStatus::Offline)->count(),
            'deliveredToday' => $deliveredToday,
            'driverOptions' => $drivers->pluck('name', 'id'),
        ];
    }

    /** Called by drag-and-drop or the card's select. */
    public function assign(int $orderId, int $driverId): void
    {
        $order = Order::query()->findOrFail($orderId);
        $this->authorize('assign', $order);
        $driver = Driver::query()->findOrFail($driverId);
        RunsActions::run(fn () => app(AssignOrder::class)->handle($order, $driver, auth()->user()),
            __('admin.notify.assigned_to', ['number' => $order->number, 'name' => $driver->name]));
    }

    public function unassign(int $orderId): void
    {
        $order = Order::query()->findOrFail($orderId);
        $this->authorize('assign', $order);
        RunsActions::run(fn () => app(UnassignOrder::class)->handle($order, auth()->user()), __('admin.notify.unassigned'));
    }

    public function returnOrder(int $orderId): void
    {
        $order = Order::query()->findOrFail($orderId);
        $this->authorize('return', $order);
        RunsActions::run(fn () => app(ReturnOrder::class)->handle($order, auth()->user(), __('wassel.events.returned_by_staff')), __('admin.notify.returned'));
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('newOrder')->label(__('admin.actions.new_order'))->icon(Heroicon::OutlinedPlus)
                ->modalWidth('3xl')->schema(OrderForm::components())
                ->action(fn (array $data) => OrderForm::create($data)),
            Action::make('liveMap')->label(__('admin.map.title'))->icon(Heroicon::OutlinedMap)->color('gray')->url(fn () => LiveMap::getUrl()),
            Action::make('orders')->label(__('admin.resources.order.many'))->icon(Heroicon::OutlinedArchiveBox)->color('gray')->url(fn () => OrderResource::getUrl('index')),
        ];
    }

    /** @param Collection<int, Order> $orders */
    public static function waitedMinutes(Order $o): int
    {
        return (int) $o->updated_at->diffInMinutes(now(), true);
    }
}
