<?php

namespace App\Http\Controllers\Api;

use App\Actions\Tickets\DecideQuote;
use App\Http\Controllers\Controller;
use App\Models\Ticket;
use App\Support\TrackingView;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** Public JSON of the tracking page (no login; the 32-character token is the secret). */
class TrackingController extends Controller
{
    /** @unauthenticated */
    public function show(string $token): JsonResponse
    {
        $ticket = Ticket::query()->where('tracking_token', $token)->firstOrFail();

        return response()->json(['data' => TrackingView::for($ticket)]);
    }

    /**
     * Customer approves or rejects the pending quote.
     *
     * @unauthenticated
     */
    public function decide(Request $request, string $token, DecideQuote $action): JsonResponse
    {
        $data = $request->validate([
            'quote_id' => ['required', 'integer'],
            'decision' => ['required', 'in:approve,reject'],
            'comment' => ['nullable', 'string', 'max:300'],
        ]);
        $ticket = Ticket::query()->where('tracking_token', $token)->firstOrFail();
        $ticket = $action->handle($ticket, (int) $data['quote_id'], $data['decision'] === 'approve', $data['comment'] ?? null);

        return response()->json(['data' => TrackingView::for($ticket)]);
    }
}
