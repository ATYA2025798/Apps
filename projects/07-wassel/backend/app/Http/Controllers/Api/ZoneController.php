<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\ZoneResource;
use App\Models\Zone;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class ZoneController extends Controller
{
    /** Served zones with their delivery fee (agorot). */
    public function index(): AnonymousResourceCollection
    {
        return ZoneResource::collection(Zone::query()->active()->orderBy('name')->get());
    }
}
