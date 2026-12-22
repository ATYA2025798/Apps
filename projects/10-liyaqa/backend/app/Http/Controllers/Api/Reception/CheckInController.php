<?php

namespace App\Http\Controllers\Api\Reception;

use App\Actions\CheckIns\SyncCheckIns;
use App\Http\Controllers\Controller;
use App\Queries\GymStats;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CheckInController extends Controller
{
    /**
     * POST /reception/check-ins/batch {items: [{client_uuid, qr_token|member_id, section_id, checked_at, device_id?, client_result?}]}
     * → {data: [{client_uuid, status: created|duplicate|error, id, result, reason, counted, mismatch, error}]}
     */
    public function batch(Request $request, SyncCheckIns $sync): JsonResponse
    {
        $data = $request->validate([
            'items' => ['required', 'array', 'min:1', 'max:500'],
            'items.*.client_uuid' => ['required', 'uuid', 'distinct'],
            'items.*.qr_token' => ['nullable', 'string', 'max:4096', 'required_without:items.*.member_id'],
            'items.*.member_id' => ['nullable', 'integer', 'required_without:items.*.qr_token'],
            'items.*.section_id' => ['required', 'integer'],
            'items.*.checked_at' => ['required', 'date'],
            'items.*.device_id' => ['nullable', 'string', 'max:80'],
            'items.*.client_result' => ['nullable', 'in:allowed,denied'],
        ]);

        return response()->json(['data' => $sync->handle($data['items'], $request->user())]);
    }

    /** GET /reception/today — server counters for today (visits, allowed, denied). */
    public function today(): JsonResponse
    {
        return response()->json(['data' => GymStats::checkInsOn()]);
    }
}
