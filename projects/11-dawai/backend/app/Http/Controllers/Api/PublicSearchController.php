<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\MedicineResource;
use App\Http\Resources\PublicPharmacyResource;
use App\Models\Medicine;
use App\Models\SearchLog;
use App\Queries\PublicAvailability;
use App\Support\Settings;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/** Public / patient search. No quantities, no prices, no hidden pharmacies — ever. */
class PublicSearchController extends Controller
{
    public function __construct(private PublicAvailability $availability) {}

    /** GET /medicines/search?q= (brand name, active ingredient or barcode) */
    public function search(Request $request): AnonymousResourceCollection
    {
        $data = $request->validate([
            'q' => ['required', 'string', 'min:2', 'max:80'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:50'],
            'district' => ['nullable', 'string', 'max:80'],
        ]);
        $page = Medicine::query()->search($data['q'])->with('activeIngredient')
            ->orderBy('name_ar')->paginate($data['per_page'] ?? 20)->withQueryString();

        $counts = $this->availability->pharmacyCounts($page->getCollection()->pluck('id')->all());
        $page->getCollection()->each(fn (Medicine $m) => $m->setAttribute('pharmacies_count', $counts[$m->id] ?? 0));

        if ($page->total() === 0 && $page->currentPage() === 1) {
            SearchLog::query()->create(['medicine_id' => null, 'query' => mb_substr($data['q'], 0, 120), 'district' => $data['district'] ?? null, 'found' => false]);
        }

        return MedicineResource::collection($page);
    }

    /** GET /medicines/{id}/availability?lat=&lng=&radius=&district= → pharmacies nearest first, indicator only */
    public function availability(Request $request, Medicine $medicine): JsonResponse
    {
        $data = $request->validate([
            'lat' => ['nullable', 'numeric', 'between:-90,90', 'required_with:lng'],
            'lng' => ['nullable', 'numeric', 'between:-180,180', 'required_with:lat'],
            'radius' => ['nullable', 'numeric', 'min:0.5', 'max:'.config('dawai.max_radius_km')],
            'district' => ['nullable', 'string', 'max:80'],
        ]);
        $lat = isset($data['lat']) ? (float) $data['lat'] : null;
        $lng = isset($data['lng']) ? (float) $data['lng'] : null;
        $radius = $lat !== null ? (float) ($data['radius'] ?? Settings::defaultRadiusKm()) : null;

        $rows = $this->availability->forMedicine($medicine, $lat, $lng, $radius, $data['district'] ?? null);

        return response()->json([
            'medicine' => new MedicineResource($medicine->load('activeIngredient')),
            'data' => PublicPharmacyResource::collection($rows),
            'found' => $rows !== [],
        ]);
    }

    /** GET /medicines/{id}/alternatives — same active ingredient and strength (same form first). */
    public function alternatives(Medicine $medicine): AnonymousResourceCollection
    {
        $alts = $this->availability->alternatives($medicine);
        $counts = $this->availability->pharmacyCounts($alts->pluck('id')->all());
        $alts->each(fn (Medicine $m) => $m->setAttribute('pharmacies_count', $counts[$m->id] ?? 0));

        return MedicineResource::collection($alts);
    }
}
