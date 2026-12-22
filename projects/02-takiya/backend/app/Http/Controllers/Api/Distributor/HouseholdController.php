<?php

namespace App\Http\Controllers\Api\Distributor;

use App\Http\Controllers\Controller;
use App\Http\Resources\HouseholdResource;
use App\Models\Household;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Carbon;

class HouseholdController extends Controller
{
    use Concerns;

    /**
     * GET /distributor/households?point=&updated_since=&per_page= — households of my point for local storage.
     * With updated_since, households deleted or moved to another point are included (deleted=true) so the phone can drop them.
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        $data = $request->validate([
            'point' => ['required', 'integer'],
            'updated_since' => ['nullable', 'date'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:500'],
        ]);
        $point = $this->myPoint($request, $data['point']);

        $households = Household::query()
            ->where(fn ($q) => $q->where('default_point_id', $point->id)
                // families moved to another point since: the phone must drop them, or it keeps serving them
                ->when($data['updated_since'] ?? null, fn ($q, $since) => $q->orWhereHas('activities', fn ($a) => $a
                    ->where('properties->old->default_point_id', $point->id)->where('created_at', '>', Carbon::parse($since)->utc()))))
            ->when($data['updated_since'] ?? null,
                fn ($q, $since) => $q->withTrashed()->where('updated_at', '>', Carbon::parse($since)->utc()),
            )
            ->orderBy('id')
            ->paginate($data['per_page'] ?? 200);

        return HouseholdResource::collection($households);
    }
}
