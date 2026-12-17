<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Ticket;
use App\Support\Qr;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/** 80 mm thermal intake receipt (HTML for printing, acceptance criterion: Arabic prints correctly). */
class ReceiptController extends Controller
{
    public function show(Ticket $ticket): View
    {
        Gate::authorize('view', $ticket);
        $ticket->load(['customer', 'device', 'receiver']);

        return view('receipt.intake', [
            'ticket' => $ticket,
            'qr' => Qr::svg($ticket->trackingUrl()),
            'shop' => config('siyanati.shop'),
            'terms' => config('siyanati.receipt_terms'),
            'autoprint' => request()->boolean('print'),
        ]);
    }
}
