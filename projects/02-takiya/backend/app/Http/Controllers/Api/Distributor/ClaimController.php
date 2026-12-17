<?php

namespace App\Http\Controllers\Api\Distributor;

use App\Actions\Claims\SyncClaims;
use App\Http\Controllers\Controller;
use App\Http\Requests\SyncClaimsRequest;
use App\Http\Resources\ClaimResource;
use App\Models\MealClaim;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Carbon;

class ClaimController extends Controller
{
    use Concerns;

    /**
     * GET /distributor/claims?batch=&point=&updated_since= — claims already recorded for the batch
     * (by any device) for households of my point, so the phone can block duplicates offline.
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        $data = $request->validate([
            'batch' => ['required', 'integer'],
            'point' => ['required', 'integer'],
            'updated_since' => ['nullable', 'date'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:1000'],
        ]);
        $point = $this->myPoint($request, $data['point']);

        $claims = MealClaim::query()
            ->where('batch_id', $data['batch'])
            ->where(fn ($q) => $q->where('point_id', $point->id)
                ->orWhereHas('household', fn ($h) => $h->where('default_point_id', $point->id)))
            ->when($data['updated_since'] ?? null, fn ($q, $since) => $q->where('updated_at', '>', Carbon::parse($since)->utc()))
            ->orderBy('id')
            ->paginate($data['per_page'] ?? 500);

        return ClaimResource::collection($claims);
    }

    /** POST /distributor/claims/batch {claims: [...]} — idempotent by client_uuid, per-item results. */
    public function batch(SyncClaimsRequest $request, SyncClaims $sync): JsonResponse
    {
        $results = $sync->handle($request->user(), $request->validated('claims'));

        return response()->json([
            'data' => $results,
            'summary' => collect($results)->countBy('status')->all(),
        ]);
    }
}
