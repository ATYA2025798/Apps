<?php

namespace App\Http\Resources;

use App\Models\Group;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Group */
class GroupResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'code' => $this->code,
            'course' => $this->whenLoaded('course', fn () => ['id' => $this->course->id, 'title' => $this->course->title]),
            'trainer' => $this->whenLoaded('trainer', fn () => ['id' => $this->trainer->id, 'name' => $this->trainer->name]),
            'room' => $this->whenLoaded('room', fn () => $this->room ? ['id' => $this->room->id, 'name' => $this->room->name] : null),
            'start_date' => $this->start_date->toDateString(),
            'end_date' => $this->end_date->toDateString(),
            'days' => array_map('intval', $this->days ?? []),
            'start_time' => substr((string) $this->start_time, 0, 5),
            'end_time' => substr((string) $this->end_time, 0, 5),
            'capacity' => $this->capacity,
            'status' => $this->status->value,
            'status_label' => $this->status->label(),
            'students_count' => $this->whenCounted('attending_enrollments'),
            'sessions_count' => $this->whenCounted('sessions'),
            'held_sessions_count' => $this->whenCounted('held_sessions'),
            'next_session' => $this->when(isset($this->next_session), fn () => $this->next_session ? new SessionResource($this->next_session) : null),
        ];
    }
}
