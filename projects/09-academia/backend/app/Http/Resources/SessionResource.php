<?php

namespace App\Http\Resources;

use App\Models\GroupSession;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin GroupSession */
class SessionResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'group_id' => $this->group_id,
            'number' => $this->number,
            'date' => $this->date->toDateString(),
            'start_time' => substr((string) $this->start_time, 0, 5),
            'end_time' => substr((string) $this->end_time, 0, 5),
            'starts_at' => $this->startsAt()->toIso8601String(),
            'ends_at' => $this->endsAt()->toIso8601String(),
            'topic' => $this->topic,
            'status' => $this->status->value,
            'status_label' => $this->status->label(),
            'opened_at' => $this->opened_at?->toIso8601String(),
            'closed_at' => $this->closed_at?->toIso8601String(),
            'group' => $this->whenLoaded('group', fn () => [
                'id' => $this->group->id,
                'code' => $this->group->code,
                'course_title' => $this->group->course?->title,
                'room' => $this->group->room?->name,
                'trainer' => $this->group->trainer?->name,
            ]),
            'present_count' => $this->whenCounted('present_attendances'),
            'my_attendance' => $this->when(isset($this->my_attendance), fn () => $this->my_attendance ? [
                'status' => $this->my_attendance->status->value,
                'status_label' => $this->my_attendance->status->label(),
            ] : null),
        ];
    }
}
