<?php

namespace App\Http\Resources;

use App\Models\Recitation;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Recitation */
class RecitationResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'client_uuid' => $this->client_uuid,
            'student_id' => $this->student_id,
            'type' => $this->type->value,
            'type_label' => $this->type->label(),
            'from' => ['surah' => $this->from_surah, 'ayah' => $this->from_ayah],
            'to' => ['surah' => $this->to_surah, 'ayah' => $this->to_ayah],
            'range_label' => $this->rangeLabel(),
            'pages' => ['from' => $this->from_page, 'to' => $this->to_page, 'count' => $this->pages_count],
            'grade' => $this->grade,
            'mistakes' => $this->mistakes,
            'note' => $this->note,
            'recited_on' => $this->recited_on->toDateString(),
            'teacher' => $this->teacher?->name,
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
