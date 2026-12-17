<?php

namespace App\Http\Controllers\Api\Agent;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreOrphanUpdateRequest;
use App\Http\Resources\AgentOrphanResource;
use App\Http\Resources\OrphanUpdateResource;
use App\Models\Orphan;
use App\Models\OrphanUpdate;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Gate;

class OrphanController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $data = $request->validate([
            'updated_since' => ['nullable', 'date'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ]);

        $orphans = Orphan::query()->with('guardian')->assignedTo($request->user())
            ->when($data['updated_since'] ?? null, fn ($q, $since) => $q->where('updated_at', '>', $since))
            ->orderBy('id')
            ->paginate($data['per_page'] ?? 50);

        return AgentOrphanResource::collection($orphans);
    }

    public function show(Orphan $orphan): AgentOrphanResource
    {
        Gate::authorize('view', $orphan);

        return new AgentOrphanResource($orphan->load('guardian'));
    }

    /** POST /agent/orphans/{id}/updates — idempotent by client_uuid. */
    public function storeUpdate(StoreOrphanUpdateRequest $request, Orphan $orphan): JsonResponse
    {
        Gate::authorize('addUpdate', $orphan);
        $data = $request->validated();

        $existing = OrphanUpdate::query()->where('client_uuid', $data['client_uuid'])->first();
        if ($existing) {
            abort_unless($existing->orphan_id === $orphan->id && $existing->author_id === $request->user()->id, 409);

            return (new OrphanUpdateResource($existing))->response()->setStatusCode(200);
        }

        $update = $orphan->updates()->create([
            'client_uuid' => $data['client_uuid'],
            'author_id' => $request->user()->id,
            'type' => $data['type'],
            'body' => $data['body'],
            'visible_to_sponsor' => $data['visible_to_sponsor'] ?? true,
        ]);

        return (new OrphanUpdateResource($update))->response()->setStatusCode(201);
    }
}
