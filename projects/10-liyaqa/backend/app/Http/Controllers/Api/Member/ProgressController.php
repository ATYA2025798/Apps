<?php

namespace App\Http\Controllers\Api\Member;

use App\Http\Controllers\Controller;
use App\Http\Resources\MeasurementResource;
use App\Http\Resources\WorkoutPlanResource;
use App\Support\Clock;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** GET /me/progress — measurements (oldest first, for the chart) + workout plan + visit counts. */
class ProgressController extends Controller
{
    use CurrentMember;

    public function show(Request $request): JsonResponse
    {
        $member = $this->member($request);
        $plan = $member->workoutPlan()->with('trainer.user')->first();
        [$monthStart] = Clock::dayRange(Clock::now()->startOfMonth()->toDateString());

        return response()->json(['data' => [
            'measurements' => MeasurementResource::collection($member->measurements()->with('trainer.user')->orderBy('measured_on')->get()),
            'workout_plan' => $plan ? new WorkoutPlanResource($plan) : null,
            'visits' => [
                'this_month' => $member->checkIns()->where('counted', true)->where('checked_at', '>=', $monthStart)->count(),
                'total' => $member->checkIns()->where('counted', true)->count(),
            ],
        ]]);
    }
}
