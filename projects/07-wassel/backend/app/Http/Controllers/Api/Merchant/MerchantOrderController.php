<?php

namespace App\Http\Controllers\Api\Merchant;

use App\Actions\Orders\CreateOrder;
use App\Enums\FeePayer;
use App\Enums\OrderStatus;
use App\Http\Controllers\Controller;
use App\Http\Resources\AddressResource;
use App\Http\Resources\MerchantSettlementResource;
use App\Http\Resources\OrderResource;
use App\Models\Customer;
use App\Models\Merchant;
use App\Models\Order;
use App\Support\Phone;
use Carbon\CarbonImmutable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class MerchantOrderController extends Controller
{
    /** The merchant's orders (newest first). Filters: status, updated_since. */
    public function index(Request $request): AnonymousResourceCollection
    {
        $data = $request->validate([
            'status' => ['nullable', Rule::enum(OrderStatus::class)],
            'updated_since' => ['nullable', 'date'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ]);
        $q = Order::query()->where('merchant_id', self::merchant($request)->id)->with(['merchant', 'customer', 'address', 'zone', 'driver'])->latest('id');
        if (! empty($data['status'])) {
            $q->where('status', $data['status']);
        }
        if (! empty($data['updated_since'])) {
            $q->where('updated_at', '>', CarbonImmutable::parse($data['updated_since'])->utc());
        }

        return OrderResource::collection($q->paginate($data['per_page'] ?? 30)->withQueryString());
    }

    public function show(Request $request, Order $order): OrderResource
    {
        Gate::authorize('view', $order);

        return new OrderResource($order->load(['merchant', 'customer', 'address', 'zone', 'driver', 'events', 'proof']));
    }

    /**
     * Create an order. Idempotent by client_uuid (201 the first time, 200 with the same order afterwards).
     * Give either address_id (a saved address of this customer) or zone_id + address_description (+ optional lat/lng).
     * Amounts in agorot.
     */
    public function store(Request $request, CreateOrder $create): JsonResponse
    {
        Gate::authorize('create', Order::class);
        $data = $request->validate([
            'client_uuid' => ['nullable', 'uuid'],
            'customer_phone' => ['required', 'string', 'regex:'.Phone::ANY_REGEX],
            'customer_name' => ['nullable', 'string', 'max:120'],
            'address_id' => ['nullable', 'integer'],
            'zone_id' => ['required_without:address_id', 'nullable', 'integer'],
            'address_description' => ['required_without:address_id', 'nullable', 'string', 'min:5', 'max:500'],
            'lat' => ['nullable', 'numeric', 'between:-90,90', 'required_with:lng'],
            'lng' => ['nullable', 'numeric', 'between:-180,180', 'required_with:lat'],
            'goods_value' => ['nullable', 'integer', 'min:0', 'max:100000000'],
            'cod_amount' => ['required', 'integer', 'min:0', 'max:100000000'],
            'fee_payer' => ['nullable', Rule::enum(FeePayer::class)],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);
        $r = $create->handle(self::merchant($request), $data, $request->user());

        return (new OrderResource($r['order']->load(['merchant', 'customer', 'address', 'zone', 'driver'])))
            ->response()->setStatusCode($r['created'] ? 201 : 200);
    }

    /** Saved addresses of a customer this merchant already delivered to (to pick instead of retyping). */
    public function lookup(Request $request): JsonResponse
    {
        $data = $request->validate(['phone' => ['required', 'string', 'regex:'.Phone::ANY_REGEX]]);
        $customer = Customer::query()->visibleTo($request->user())->where('phone', $data['phone'])->with('addresses.zone')->first();

        return response()->json(['data' => $customer ? [
            'name' => $customer->name,
            'phone' => $customer->phone,
            'addresses' => AddressResource::collection($customer->addresses),
        ] : null]);
    }

    public function settlements(Request $request): AnonymousResourceCollection
    {
        return MerchantSettlementResource::collection(self::merchant($request)->settlements()->latest('period_to')->paginate(30));
    }

    public static function merchant(Request $request): Merchant
    {
        $m = $request->user()->merchant;
        abort_unless($m !== null, 403, __('wassel.errors.not_merchant'));

        return $m;
    }
}
