<?php

namespace App\Http\Resources;

use App\Models\WorkoutPlan;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin WorkoutPlan */
class WorkoutPlanResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'title' => $this->title,
            'days' => $this->days,
            'notes' => $this->notes,
            'trainer' => $this->trainer?->user?->name,
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
