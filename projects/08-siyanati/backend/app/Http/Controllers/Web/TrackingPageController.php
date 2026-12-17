<?php

namespace App\Http\Controllers\Web;

use App\Actions\Tickets\DecideQuote;
use App\Exceptions\BusinessRuleException;
use App\Http\Controllers\Controller;
use App\Models\Ticket;
use App\Support\TrackingView;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Public device tracking page opened from the receipt QR or the WhatsApp link (spec §4 "/s/{token}"). */
class TrackingPageController extends Controller
{
    public function show(string $token): View
    {
        $ticket = Ticket::query()->where('tracking_token', $token)->firstOrFail();

        return view('public.track', ['t' => TrackingView::for($ticket), 'token' => $token]);
    }

    public function decide(Request $request, string $token, DecideQuote $action): RedirectResponse
    {
        $data = $request->validate([
            'quote_id' => ['required', 'integer'],
            'decision' => ['required', 'in:approve,reject'],
            'comment' => ['nullable', 'string', 'max:300'],
        ]);
        $ticket = Ticket::query()->where('tracking_token', $token)->firstOrFail();
        try {
            $action->handle($ticket, (int) $data['quote_id'], $data['decision'] === 'approve', $data['comment'] ?? null);
        } catch (BusinessRuleException $e) {
            return redirect()->route('track', $token)->withErrors(['quote' => $e->getMessage()]);
        }

        return redirect()->route('track', $token)->with('decided', $data['decision']);
    }
}
