<?php

namespace App\Http\Controllers\Api\Distributor;

use App\Http\Controllers\Controller;
use App\Http\Resources\BatchResource;
use App\Models\CookingBatch;
use App\Support\PortionRules;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class TodayController extends Controller
{
    use Concerns;

    /**
     * GET /distributor/today?point= — the open (distributing) batch allocated to my point,
     * my point's allocation and what was already handed out there, plus the portion rule for offline calculation.
     */
    public function show(Request $request): JsonResponse
    {
        $request->validate(['point' => ['required', 'integer']]);
        $point = $this->myPoint($request, $request->integer('point'));

        $batch = CookingBatch::query()->open()
            ->whereHas('allocations', fn ($q) => $q->where('point_id', $point->id))
            ->orderByDesc('date')->orderByDesc('id')->first();

        $allocation = $batch?->allocations()->where('point_id', $point->id)->value('portions');

        return response()->json([
            'data' => [
                'point' => ['id' => $point->id, 'name' => $point->name],
                'batch' => $batch ? new BatchResource($batch) : null,
                'allocation' => $allocation,
                'distributed' => $batch ? $batch->distributedPortions($point->id) : 0,
                'portion_rules' => PortionRules::current()->toArray(),
                'server_time' => now()->toIso8601String(),
            ],
        ]);
    }
}
