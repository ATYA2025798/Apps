<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\PartResource;
use App\Models\Part;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Gate;

class PartController extends Controller
{
    /** Spare parts search for the technician (name, SKU or compatible model). `model` puts compatible parts first. */
    public function index(Request $request): AnonymousResourceCollection
    {
        Gate::authorize('viewAny', Part::class);
        $data = $request->validate([
            'search' => ['nullable', 'string', 'max:80'],
            'model' => ['nullable', 'string', 'max:80'],
            'in_stock' => ['sometimes', 'boolean'],
            'updated_since' => ['sometimes', 'date'],
        ]);
        $q = Part::query()->search($data['search'] ?? null);
        if (! empty($data['model'])) {
            $q->orderByRaw('CASE WHEN compatible_models LIKE ? THEN 0 ELSE 1 END', ['%"'.str_replace(['%', '_', '"'], ['\%', '\_', ''], $data['model']).'"%']);
        }
        if ($request->boolean('in_stock')) {
            $q->where('quantity', '>', 0);
        }
        if (! empty($data['updated_since'])) {
            $q->where('updated_at', '>', Carbon::parse($data['updated_since']));
        }

        return PartResource::collection($q->orderBy('name')->paginate(50));
    }
}
