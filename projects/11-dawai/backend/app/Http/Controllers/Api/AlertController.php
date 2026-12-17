<?php

namespace App\Http\Controllers\Api;

use App\Actions\Patient\NotifyAvailability;
use App\Exceptions\BusinessRuleException;
use App\Http\Controllers\Controller;
use App\Http\Resources\AlertResource;
use App\Models\AvailabilityAlert;
use App\Models\Medicine;
use App\Models\Pharmacy;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/** "Notify me when available" — a patient's own alerts only. */
class AlertController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $this->authorize('viewAny', AvailabilityAlert::class);

        return AlertResource::collection(
            AvailabilityAlert::query()->where('user_id', $request->user()->id)
                ->with(['medicine', 'activeIngredient', 'notifiedPharmacy'])->latest('id')->paginate(50)
        );
    }

    public function store(Request $request): JsonResponse
    {
        $this->authorize('create', AvailabilityAlert::class);
        $data = $request->validate([
            'medicine_id' => ['nullable', 'integer', 'exists:medicines,id', 'required_without:active_ingredient_id'],
            'active_ingredient_id' => ['nullable', 'integer', 'exists:active_ingredients,id'],
            'district' => ['nullable', 'string', 'max:80'],
            'lat' => ['nullable', 'numeric', 'between:-90,90', 'required_with:lng'],
            'lng' => ['nullable', 'numeric', 'between:-180,180', 'required_with:lat'],
            'radius_km' => ['nullable', 'integer', 'min:1', 'max:'.config('dawai.max_radius_km')],
        ]);
        if (empty($data['medicine_id']) && empty($data['active_ingredient_id'])) {
            throw new BusinessRuleException(__('dawai.errors.alert_target'), 'medicine_id');
        }
        if (isset($data['lat']) && empty($data['radius_km'])) {
            $data['radius_km'] = (int) config('dawai.default_radius_km');
        }

        $alert = AvailabilityAlert::query()->firstOrCreate(
            ['user_id' => $request->user()->id, 'medicine_id' => $data['medicine_id'] ?? null,
                'active_ingredient_id' => empty($data['medicine_id']) ? ($data['active_ingredient_id'] ?? null) : null, 'notified_at' => null],
            ['district' => $data['district'] ?? null, 'lat' => $data['lat'] ?? null, 'lng' => $data['lng'] ?? null, 'radius_km' => $data['radius_km'] ?? null],
        );

        return (new AlertResource($alert->load(['medicine', 'activeIngredient', 'notifiedPharmacy'])))
            ->response()->setStatusCode($alert->wasRecentlyCreated ? 201 : 200);
    }

    public function destroy(Request $request, AvailabilityAlert $alert): JsonResponse
    {
        $this->authorize('delete', $alert);
        $alert->delete();

        return response()->json(['message' => 'ok']);
    }
}
