<?php

namespace App\Http\Controllers\Api\Distributor;

use App\Models\DistributionPoint;
use Illuminate\Http\Request;

trait Concerns
{
    /** The requested point, only if it is assigned to the current distributor (404 otherwise). */
    protected function myPoint(Request $request, int|string|null $pointId): DistributionPoint
    {
        return $request->user()->points()->where('distribution_points.id', (int) $pointId)->firstOrFail();
    }
}
