<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Support\Tracking;
use Illuminate\Http\JsonResponse;

class TrackingController extends Controller
{
    /**
     * Public tracking data for the customer's page (no customer phone, no full address).
     *
     * @unauthenticated
     */
    public function show(string $token): JsonResponse
    {
        $order = Order::withTrashed()->where('tracking_token', $token)->with(['driver', 'merchant', 'zone', 'events'])->firstOrFail();

        return response()->json(['data' => Tracking::publicData($order)]);
    }
}
