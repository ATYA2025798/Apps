<?php

namespace App\Http\Resources;

use App\Enums\AssessmentStatus;
use App\Enums\CaseStage;
use App\Models\CaseFile;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * What a home owner sees: their own file only — stage path, timeline (without staff names), damage level,
 * estimated cost and appeals. No partner amounts, no other units, no ID numbers.
 *
 * @mixin CaseFile
 */
class OwnerCaseResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $unit = $this->unit;
        $current = $this->stage->position();

        return [
            'file_number' => $this->file_number,
            'stage' => $this->stage->value,
            'stage_label' => $this->stage->label(),
            'stage_help' => $this->stage === CaseStage::Surveyed && $unit?->latestAssessment?->status === AssessmentStatus::Rejected
                ? __('imar.owner.resurvey') : __('imar.owner.stage_help.'.$this->stage->value),
            'stages' => array_map(fn (CaseStage $s) => [
                'key' => $s->value,
                'label' => $s->label(),
                'state' => $s->position() < $current ? 'done' : ($s === $this->stage ? 'current' : 'todo'),
            ], CaseStage::cases()),
            'unit' => [
                'owner_name' => $unit?->owner_name,
                'area' => $unit?->building?->area?->label(),
                'building_code' => $unit?->building?->code,
                'floor' => $unit?->floor,
                'unit_number' => $unit?->unit_number,
                'damage_level' => $unit?->latestAssessment?->damage_level?->value,
                'damage_label' => $unit?->latestAssessment?->damage_level?->label(),
            ],
            'estimated_cost' => $this->estimated_cost,
            'currency' => $this->currency,
            'timeline' => $this->events->map(fn ($e) => [
                'from' => $e->from_stage?->value,
                'to' => $e->to_stage->value,
                'label' => $e->to_stage->label(),
                'note' => $e->to_stage->ownerReadsNote() ? $e->note : null,
                'at' => $e->at->toIso8601String(),
            ])->values(),
            'appeals' => $this->appeals->map(fn ($a) => [
                'id' => $a->id,
                'text' => $a->text,
                'status' => $a->status->value,
                'status_label' => $a->status->label(),
                'response' => $a->response,
                'created_at' => $a->created_at?->toIso8601String(),
                'responded_at' => $a->responded_at?->toIso8601String(),
            ])->values(),
            'can_appeal' => ! $this->appeals->contains(fn ($a) => $a->status->value === 'open'),
        ];
    }
}
