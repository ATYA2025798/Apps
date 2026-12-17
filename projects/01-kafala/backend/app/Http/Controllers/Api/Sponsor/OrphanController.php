<?php

namespace App\Http\Controllers\Api\Sponsor;

use App\Http\Controllers\Controller;
use App\Http\Resources\OrphanUpdateResource;
use App\Models\Orphan;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Gate;

class OrphanController extends Controller
{
    /** Updates marked visible_to_sponsor for an orphan the sponsor sponsors. */
    public function updates(Request $request, Orphan $orphan): AnonymousResourceCollection
    {
        Gate::authorize('view', $orphan);
        $updates = $orphan->updates()->where('visible_to_sponsor', true)->latest()
            ->paginate(min(100, $request->integer('per_page', 30)));

        return OrphanUpdateResource::collection($updates);
    }
}
