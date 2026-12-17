<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;

/** Where to open the WebSocket (Reverb, Pusher protocol) — clients poll every 15 s when it is unreachable. */
class RealtimeController extends Controller
{
    /** @unauthenticated */
    public function __invoke(): JsonResponse
    {
        $enabled = config('broadcasting.default') === 'reverb';
        $c = config('broadcasting.connections.reverb', []);

        return response()->json([
            'enabled' => $enabled,
            'key' => $enabled ? ($c['key'] ?? null) : null,
            'host' => $enabled ? ($c['client']['host'] ?? $c['options']['host'] ?? null) : null,
            'port' => $enabled ? (int) ($c['client']['port'] ?? $c['options']['port'] ?? 8080) : null,
            'scheme' => $enabled ? ($c['client']['scheme'] ?? $c['options']['scheme'] ?? 'http') : null,
            'event' => 'queue.changed',
            'poll_seconds' => 15,
        ]);
    }
}
