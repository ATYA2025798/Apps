<?php

namespace App\Http\Resources;

use App\Models\Student;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Student */
class StudentResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'gender' => $this->gender->value,
            'birth_date' => $this->birth_date?->toDateString(),
            'age' => $this->age(),
            'level' => $this->level->value,
            'level_label' => $this->level->label(),
            'circle' => $this->whenLoaded('circle', fn () => $this->circle ? [
                'id' => $this->circle->id, 'name' => $this->circle->name,
                'teacher' => $this->circle->teacher?->name, 'center' => $this->circle->center?->name,
                'center_phone' => $this->circle->center?->phone,
            ] : null),
            'parent' => $this->whenLoaded('parent', fn () => $this->parent ? ['name' => $this->parent->name, 'phone' => $this->parent->phone] : null),
            'plan' => $this->whenLoaded('plan', fn () => $this->plan ? [
                'daily_new_lines' => $this->plan->daily_new_lines,
                'daily_review_pages' => $this->plan->daily_review_pages,
                'direction' => $this->plan->direction->value,
            ] : null),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
