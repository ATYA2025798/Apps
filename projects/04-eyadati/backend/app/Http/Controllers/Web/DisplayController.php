<?php

namespace App\Http\Controllers\Web;

use App\Domain\Queue\QueueSnapshot;
use App\Http\Controllers\Controller;
use App\Models\Clinic;
use App\Support\Clock;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * TV display for the waiting room (spec §5): /display/{clinic}?key=…
 * Full screen, very large numbers, Arabic speech (Web Speech API, ar-SA). Live over Reverb, polling every 15 s as fallback.
 * The key keeps the URL from being guessed; the page shows numbers and doctor names only — never patient names.
 */
class DisplayController extends Controller
{
    public function show(Request $request, Clinic $clinic): View
    {
        $this->guard($request, $clinic);
        $c = config('broadcasting.connections.reverb', []);

        return view('public.display', [
            'clinic' => $clinic,
            'state' => $this->payload($clinic),
            'stateUrl' => url('/display/'.$clinic->slug.'/state?key='.urlencode((string) $request->query('key'))),
            'realtime' => config('broadcasting.default') === 'reverb' ? [
                'key' => $c['key'] ?? null,
                'host' => $c['client']['host'] ?? $c['options']['host'] ?? $request->getHost(),
                'port' => (int) ($c['client']['port'] ?? $c['options']['port'] ?? 8080),
                'scheme' => $c['client']['scheme'] ?? $c['options']['scheme'] ?? 'http',
                'channel' => 'clinic.'.$clinic->id.'.display',
            ] : null,
        ]);
    }

    public function state(Request $request, Clinic $clinic): JsonResponse
    {
        $this->guard($request, $clinic);

        return response()->json($this->payload($clinic));
    }

    private function guard(Request $request, Clinic $clinic): void
    {
        abort_unless(hash_equals($clinic->display_key, (string) $request->query('key')), 404);
    }

    private function payload(Clinic $clinic): array
    {
        $date = Clock::today();

        return [
            'clinic' => $clinic->name,
            'date' => $date,
            'doctors' => $clinic->doctors()->active()->with('clinic')->orderBy('room')->get()
                ->map(fn ($d) => QueueSnapshot::build($d, $date)->toPublicArray())->values()->all(),
            'server_time' => now()->toIso8601String(),
        ];
    }
}
