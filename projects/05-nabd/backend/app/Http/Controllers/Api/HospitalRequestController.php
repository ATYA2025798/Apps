<?php

namespace App\Http\Controllers\Api;

use App\Actions\Requests\CloseRequest;
use App\Actions\Requests\CreateBloodRequest;
use App\Actions\Requests\UpdateResponseStatus;
use App\Enums\RequestStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreBloodRequestRequest;
use App\Http\Resources\BloodRequestResource;
use App\Http\Resources\ResponseResource;
use App\Models\BloodRequest;
use App\Models\RequestResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Gate;

/** Hospital staff endpoints (spec §4: `POST requests`, `POST responses/{id}/confirm-donation`). */
class HospitalRequestController extends Controller
{
    /** Requests of the staff member's hospital; `status` filter and `updated_since` for sync. */
    public function index(Request $request): AnonymousResourceCollection
    {
        Gate::authorize('viewAny', BloodRequest::class);
        $data = $request->validate([
            'status' => ['nullable', 'in:open,fulfilled,expired,cancelled'],
            'updated_since' => ['nullable', 'date'],
        ]);

        $page = BloodRequest::query()->visibleTo($request->user())
            ->with(['hospital', 'responses'])
            ->when($data['status'] ?? null, fn ($q, $s) => $q->where('status', $s))
            ->when($data['updated_since'] ?? null, fn ($q, $d) => $q->where('updated_at', '>', $d))
            ->latest()
            ->paginate(min(100, $request->integer('per_page', 30)));

        return BloodRequestResource::collection($page);
    }

    /** Create a request (verified hospitals only) — idempotent on `client_uuid`. Sends the first donor batch. */
    public function store(StoreBloodRequestRequest $request, CreateBloodRequest $create): JsonResponse
    {
        $result = $create->handle($request->validated(), $request->user());

        return (new BloodRequestResource($result['request']->load('hospital')))
            ->additional(['meta' => ['notified' => $result['request']->notifications()->count()]])
            ->response()->setStatusCode($result['created'] ? 201 : 200);
    }

    public function show(BloodRequest $bloodRequest): BloodRequestResource
    {
        Gate::authorize('view', $bloodRequest);

        return new BloodRequestResource($bloodRequest->load(['hospital', 'responses']));
    }

    /** Live follow-up of the responses (the dashboard polls the same data). */
    public function responses(BloodRequest $bloodRequest): AnonymousResourceCollection
    {
        Gate::authorize('view', $bloodRequest);

        return ResponseResource::collection($bloodRequest->responses()->with('donor')->latest('updated_at')->get());
    }

    public function cancel(BloodRequest $bloodRequest, CloseRequest $close): BloodRequestResource
    {
        Gate::authorize('cancel', $bloodRequest);

        return new BloodRequestResource($close->handle($bloodRequest, RequestStatus::Cancelled)->load('hospital'));
    }

    public function arrived(RequestResponse $response, UpdateResponseStatus $update): ResponseResource
    {
        Gate::authorize('update', $response);

        return new ResponseResource($update->arrived($response)->load('donor'));
    }

    public function noShow(RequestResponse $response, UpdateResponseStatus $update): ResponseResource
    {
        Gate::authorize('update', $response);

        return new ResponseResource($update->noShow($response)->load('donor'));
    }

    /** Confirm the donation: creates a confirmed donation, adds a unit, fulfils the request when complete. */
    public function confirmDonation(Request $request, RequestResponse $response, UpdateResponseStatus $update): ResponseResource
    {
        Gate::authorize('update', $response);
        $data = $request->validate(['donated_on' => ['nullable', 'date_format:Y-m-d']]);

        return new ResponseResource($update->confirmDonation($response, $request->user(), $data['donated_on'] ?? null)->load('donor'));
    }
}
