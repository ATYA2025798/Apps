<?php

namespace App\Http\Controllers\Api\Agent;

use App\Actions\Deliveries\OpenDeliverySession;
use App\Http\Controllers\Controller;
use App\Http\Resources\SessionResource;
use App\Models\DeliverySession;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SessionController extends Controller
{
    /** POST /agent/sessions {client_uuid, date, region} — idempotent. */
    public function store(Request $request, OpenDeliverySession $open): JsonResponse
    {
        $data = $request->validate([
            'client_uuid' => ['required', 'uuid'],
            'date' => ['required', 'date', 'before_or_equal:tomorrow'],
            'region' => ['required', 'string', 'max:100'],
        ]);
        $existed = DeliverySession::query()->where('client_uuid', $data['client_uuid'])->exists();
        $session = $open->handle($request->user(), $data);

        return (new SessionResource($session))->response()->setStatusCode($existed ? 200 : 201);
    }
}
