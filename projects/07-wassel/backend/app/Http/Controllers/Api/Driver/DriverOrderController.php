<?php

namespace App\Http\Controllers\Api\Driver;

use App\Actions\Orders\TransitionOrder;
use App\Enums\FailureReason;
use App\Enums\OrderStatus;
use App\Http\Controllers\Controller;
use App\Http\Resources\OrderResource;
use App\Models\Driver;
use App\Models\Order;
use App\Support\Clock;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class DriverOrderController extends Controller
{
    /**
     * "طلباتي": scope=active (default; assigned → on_the_way, oldest first), today (everything touched today) or history.
     * Supports updated_since (ISO-8601) for incremental sync.
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        $data = $request->validate([
            'scope' => ['nullable', Rule::in(['active', 'today', 'history'])],
            'updated_since' => ['nullable', 'date'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ]);
        $driver = self::driver($request);
        $q = Order::query()->where('driver_id', $driver->id)->with(['merchant', 'customer', 'address', 'zone', 'driver']);
        match ($data['scope'] ?? 'active') {
            'active' => $q->whereIn('status', [OrderStatus::Assigned, OrderStatus::PickedUp, OrderStatus::OnTheWay])
                ->orderByRaw("CASE status WHEN 'on_the_way' THEN 0 WHEN 'picked_up' THEN 1 ELSE 2 END")->orderBy('assigned_at'),
            'today' => $q->where('updated_at', '>=', Clock::at(Clock::today(), '00:00'))->latest('updated_at'),
            'history' => $q->whereIn('status', [OrderStatus::Delivered, OrderStatus::Failed, OrderStatus::Returned])->latest('updated_at'),
        };
        if (! empty($data['updated_since'])) {
            $q->where('updated_at', '>', CarbonImmutable::parse($data['updated_since'])->utc());
        }

        return OrderResource::collection($q->paginate($data['per_page'] ?? 50)->withQueryString());
    }

    public function show(Request $request, Order $order): OrderResource
    {
        Gate::authorize('view', $order);

        return new OrderResource($order->load(['merchant', 'customer', 'address', 'zone', 'driver', 'events', 'proof']));
    }

    /**
     * Move an order one step (multipart when sending a photo). Idempotent by client_uuid.
     * delivered: recipient_name required, collected_amount (agorot; defaults to amount_to_collect — a different amount needs a note).
     * failed: reason required (no_answer|wrong_address|refused|postponed|not_enough_cash|other; "other" needs a note).
     */
    public function status(Request $request, Order $order, TransitionOrder $transition): OrderResource
    {
        Gate::authorize('transition', $order);
        $data = $request->validate([
            'status' => ['required', Rule::in([OrderStatus::PickedUp->value, OrderStatus::OnTheWay->value, OrderStatus::Delivered->value, OrderStatus::Failed->value])],
            'client_uuid' => ['nullable', 'uuid'],
            'reason' => ['nullable', Rule::enum(FailureReason::class)],
            'note' => ['nullable', 'string', 'max:500'],
            'recipient_name' => ['nullable', 'string', 'max:120'],
            'collected_amount' => ['nullable', 'integer', 'min:0', 'max:100000000'],
            'lat' => ['nullable', 'numeric', 'between:-90,90'],
            'lng' => ['nullable', 'numeric', 'between:-180,180'],
            'happened_at' => ['nullable', 'date'],
            'photo' => ['nullable', 'image', 'max:6144'],
        ]);
        if ($request->hasFile('photo')) {
            $data['photo_path'] = $request->file('photo')->store('proofs/'.$order->id, 'local');
        }
        $result = $transition->handle($order, OrderStatus::from($data['status']), $request->user(), $data);

        return (new OrderResource($result['order']->load(['merchant', 'customer', 'address', 'zone', 'driver', 'events', 'proof'])))
            ->additional(['replayed' => $result['replayed']]);
    }

    public static function driver(Request $request): Driver
    {
        $driver = $request->user()->driver;
        abort_unless($driver !== null, 403, __('wassel.errors.not_driver'));

        return $driver;
    }
}
