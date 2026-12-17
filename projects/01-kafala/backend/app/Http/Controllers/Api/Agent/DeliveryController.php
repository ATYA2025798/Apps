<?php

namespace App\Http\Controllers\Api\Agent;

use App\Actions\Deliveries\AttachVideo;
use App\Actions\Deliveries\RecordDelivery;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreDeliveryRequest;
use App\Http\Resources\AgentDeliveryResource;
use App\Models\Delivery;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Gate;

class DeliveryController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $data = $request->validate([
            'updated_since' => ['nullable', 'date'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ]);

        $deliveries = Delivery::query()->with(['session', 'video', 'sponsorship'])
            ->whereHas('session', fn ($q) => $q->where('agent_id', $request->user()->id))
            ->when($data['updated_since'] ?? null, fn ($q, $since) => $q->where('updated_at', '>', $since))
            ->orderBy('id')
            ->paginate($data['per_page'] ?? 50);

        return AgentDeliveryResource::collection($deliveries);
    }

    /** POST /agent/deliveries — 201 when created, 200 when the same client_uuid was already received. */
    public function store(StoreDeliveryRequest $request, RecordDelivery $record): JsonResponse
    {
        $delivery = $record->handle($request->user(), $request->validated());

        return (new AgentDeliveryResource($delivery->load(['session', 'video', 'sponsorship'])))
            ->response()->setStatusCode($record->wasCreated ? 201 : 200);
    }

    /** PATCH /agent/deliveries/{uuid}/video {upload_id} */
    public function attachVideo(Request $request, string $uuid, AttachVideo $attach): AgentDeliveryResource
    {
        $data = $request->validate(['upload_id' => ['required', 'uuid']]);
        $delivery = Delivery::query()->where('client_uuid', $uuid)->firstOrFail();
        Gate::authorize('attachVideo', $delivery);

        $delivery = $attach->handle($request->user(), $delivery, $data['upload_id']);

        return new AgentDeliveryResource($delivery->load(['session', 'video', 'sponsorship']));
    }
}
