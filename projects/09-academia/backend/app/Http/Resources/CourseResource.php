<?php

namespace App\Http\Resources;

use App\Models\Course;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Course */
class CourseResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'title' => $this->title,
            'slug' => $this->slug,
            'description' => $this->description,
            'category' => $this->category,
            'duration_hours' => $this->duration_hours,
            'price_minor' => $this->price_minor,
            'currency' => $this->currency->value,
            'price_label' => $this->formattedPrice(),
            'image_url' => $this->image_path ? asset('storage/'.$this->image_path) : null,
            'min_attendance_pct' => $this->min_attendance_pct,
            'min_grade_pct' => $this->min_grade_pct,
            'open_groups' => GroupResource::collection($this->whenLoaded('groups')),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
