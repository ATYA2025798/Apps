<?php

namespace App\Http\Controllers\Api\Distributor;

use App\Http\Controllers\Controller;
use App\Http\Resources\PointResource;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class PointController extends Controller
{
    /** GET /distributor/points — the points this distributor is assigned to. */
    public function index(Request $request): AnonymousResourceCollection
    {
        return PointResource::collection(
            $request->user()->points()->where('is_active', true)->withCount('households')->orderBy('name')->get()
        );
    }
}
