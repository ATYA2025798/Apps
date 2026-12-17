<?php

namespace App\Http\Controllers\Api\Driver;

use App\Actions\Drivers\RecordDriverLocation;
use App\Actions\Drivers\SetAvailability;
use App\Actions\Settlements\DriverCustody;
use App\Http\Controllers\Controller;
use App\Http\Resources\DriverSettlementResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class DriverController extends Controller
{
    /** The "أنا متاح" switch. */
    public function availability(Request $request, SetAvailability $action): JsonResponse
    {
        $data = $request->validate(['available' => ['required', 'boolean']]);
        $driver = $action->handle(DriverOrderController::driver($request), (bool) $data['available']);

        return response()->json([
            'status' => $driver->status->value,
            'status_label' => $driver->status->label(),
            'message' => __('wassel.api.availability.'.($data['available'] ? 'on' : 'off')),
        ]);
    }

    /**
     * Location ping (every 30 s while an order is on_the_way). Outside on_the_way nothing is stored and
     * the response says tracking=false — the app must stop sending.
     */
    public function location(Request $request, RecordDriverLocation $action): JsonResponse
    {
        $data = $request->validate([
            'lat' => ['required', 'numeric', 'between:-90,90'],
            'lng' => ['required', 'numeric', 'between:-180,180'],
            'accuracy' => ['nullable', 'integer', 'min:0', 'max:65000'],
            'recorded_at' => ['nullable', 'date'],
        ]);
        $r = $action->handle(DriverOrderController::driver($request), (float) $data['lat'], (float) $data['lng'], $data['accuracy'] ?? null, $data['recorded_at'] ?? null);

        return response()->json($r + ($r['tracking'] ? [] : ['message' => __('wassel.api.location_ignored')]), $r['tracking'] ? 200 : 409);
    }

    /** "عهدتي اليوم": open custody (cash on hand, commission, to hand over) + settlements closed today. */
    public function today(Request $request, DriverCustody $custody): JsonResponse
    {
        $driver = DriverOrderController::driver($request);
        $s = $custody->summary($driver);

        return response()->json(['data' => [
            'driver_status' => $driver->status->value,
            'active_orders' => $s['active_orders'],
            'cash_on_hand' => $s['cash_on_hand'],
            'commission' => $s['commission'],
            'to_hand_over' => $s['to_hand_over'],
            'open' => $s['open'] ? new DriverSettlementResource($s['open']) : null,
            'open_orders' => $s['open'] ? $s['open']->orders()->orderBy('delivered_at')->get()->map(fn ($o) => [
                'id' => $o->id, 'number' => $o->number, 'status' => $o->status->value,
                'collected_amount' => $o->collected_amount, 'driver_commission' => $o->driver_commission,
            ]) : [],
            'closed_today' => DriverSettlementResource::collection($s['closed_today']),
            'currency' => config('wassel.currency'),
        ]]);
    }

    /** "السجل": the driver's past settlements, newest first. */
    public function settlements(Request $request): AnonymousResourceCollection
    {
        $driver = DriverOrderController::driver($request);

        return DriverSettlementResource::collection($driver->settlements()->latest('id')->paginate(30));
    }
}
