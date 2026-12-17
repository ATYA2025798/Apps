<?php

namespace App\Http\Resources;

use App\Models\Orphan;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** Full data for the assigned field agent (he visits the family). @mixin Orphan */
class AgentOrphanResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'code' => $this->code,
            'full_name' => $this->full_name,
            'display_name' => $this->display_name,
            'birth_date' => $this->birth_date->toDateString(),
            'age' => $this->age(),
            'gender' => $this->gender->value,
            'education_stage' => $this->education_stage,
            'health_summary' => $this->health_summary,
            'privacy_level' => $this->privacy_level->value,
            'status' => $this->status->value,
            'guardian' => $this->whenLoaded('guardian', fn () => [
                'name' => $this->guardian->name,
                'relationship' => $this->guardian->relationship,
                'phone' => $this->guardian->phone,
                'address' => $this->guardian->address,
                'region' => $this->guardian->region,
            ]),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
