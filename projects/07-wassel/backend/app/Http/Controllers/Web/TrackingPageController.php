<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Support\Tracking;
use Illuminate\Contracts\View\View;

class TrackingPageController extends Controller
{
    public function show(string $token): View
    {
        $order = Order::withTrashed()->where('tracking_token', $token)->with(['driver', 'merchant', 'zone'])->first();
        abort_if(! $order, 404, __('wassel.public.not_found'));
        $c = config('broadcasting.connections.reverb', []);

        return view('public.track', [
            'data' => Tracking::publicData($order),
            'token' => $token,
            'realtime' => config('broadcasting.default') === 'reverb' ? [
                'key' => $c['key'] ?? null,
                'host' => $c['client']['host'] ?? $c['options']['host'] ?? null,
                'port' => (int) ($c['client']['port'] ?? $c['options']['port'] ?? 8080),
                'scheme' => $c['client']['scheme'] ?? $c['options']['scheme'] ?? 'http',
                'channel' => 'track.'.$token,
            ] : null,
        ]);
    }
}
