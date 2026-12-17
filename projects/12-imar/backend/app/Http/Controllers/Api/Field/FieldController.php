<?php

namespace App\Http\Controllers\Api\Field;

use App\Actions\Field\UpsertBuilding;
use App\Enums\BuildingType;
use App\Enums\DamageLevel;
use App\Http\Controllers\Controller;
use App\Http\Resources\AreaResource;
use App\Http\Resources\BoqItemResource;
use App\Http\Resources\BuildingResource;
use App\Models\Area;
use App\Models\BoqItem;
use App\Models\Building;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;

/** Reference data for the field app: my areas, their buildings (with units) and the BOQ catalogue. */
class FieldController extends Controller
{
    /** Areas assigned to the signed-in engineer. */
    public function areas(Request $request): AnonymousResourceCollection
    {
        return AreaResource::collection(
            Area::query()->visibleTo($request->user())->withCount('buildings')->orderBy('governorate')->orderBy('name')->get()
        );
    }

    /**
     * Buildings of my areas with their units (paginated, `updated_since` for incremental sync; soft-deleted
     * buildings are included with `deleted: true` so the app can drop them).
     */
    public function buildings(Request $request): AnonymousResourceCollection
    {
        $data = $request->validate([
            'area_id' => ['nullable', 'integer'],
            'updated_since' => ['nullable', 'date'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:500'],
        ]);
        $user = $request->user();
        $q = Building::withTrashed()->visibleTo($user)
            ->with(['units' => fn ($u) => $u->with(['latestAssessment', 'case'])->orderBy('floor')->orderBy('unit_number')]);
        if (! empty($data['area_id'])) {
            $q->where('area_id', $data['area_id']);
        }
        if (! empty($data['updated_since'])) {
            $since = Carbon::parse($data['updated_since'])->utc();
            // A building changes for the app when it, one of its units, or a unit's assessment changes.
            $q->where(fn ($w) => $w->where('buildings.updated_at', '>', $since)
                ->orWhereHas('units', fn ($u) => $u->where('updated_at', '>', $since)
                    ->orWhereHas('assessments', fn ($a) => $a->where('updated_at', '>', $since))));
        }

        return BuildingResource::collection($q->orderBy('id')->paginate($data['per_page'] ?? 200));
    }

    /** Add a building with its GPS position (idempotent by client_uuid: a repeat returns 200 with the same building). */
    public function storeBuilding(Request $request, UpsertBuilding $upsert): JsonResponse
    {
        $data = $request->validate([
            'client_uuid' => ['required', 'uuid'],
            'area_id' => ['required', 'integer', 'exists:areas,id'],
            'lat' => ['required', 'numeric', 'between:-90,90'],
            'lng' => ['required', 'numeric', 'between:-180,180'],
            'landmark' => ['nullable', 'string', 'max:255'],
            'floors_count' => ['nullable', 'integer', 'min:1', 'max:60'],
            'type' => ['nullable', Rule::enum(BuildingType::class)],
            'structural_damage' => ['nullable', Rule::enum(DamageLevel::class)],
        ]);
        $r = $upsert->handle($data, $request->user());

        return (new BuildingResource($r['building']->load('units')))->response()->setStatusCode($r['created'] ? 201 : 200);
    }

    /** BOQ catalogue (inactive and deleted items included with is_active=false so the app can hide them). */
    public function boqItems(Request $request): AnonymousResourceCollection
    {
        $data = $request->validate(['updated_since' => ['nullable', 'date']]);
        $q = BoqItem::withTrashed()->orderBy('category')->orderBy('code');
        if (! empty($data['updated_since'])) {
            $q->where('updated_at', '>', Carbon::parse($data['updated_since'])->utc());
        }

        return BoqItemResource::collection($q->get());
    }
}
