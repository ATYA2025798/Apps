<?php

namespace App\Http\Controllers\Api\Agent;

use App\Http\Controllers\Controller;
use App\Http\Resources\DuePaymentResource;
use App\Queries\DueDeliveriesQuery;
use App\Support\Period;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class DueDeliveryController extends Controller
{
    /** GET /agent/due-deliveries?month=YYYY-MM — payments of the month for the agent's orphans not delivered yet. */
    public function index(Request $request, DueDeliveriesQuery $query): AnonymousResourceCollection
    {
        $data = $request->validate(['month' => ['nullable', 'regex:/^\d{4}-(0[1-9]|1[0-2])$/']]);
        $month = $data['month'] ?? Period::currentMonth();

        return DuePaymentResource::collection($query->build($month, $request->user())->get())
            ->additional(['meta' => ['month' => $month]]);
    }
}
