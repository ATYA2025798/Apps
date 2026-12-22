<?php

namespace App\Http\Resources;

use App\Models\Installment;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Installment */
class InstallmentResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $state = $this->state();

        return [
            'id' => $this->id,
            'enrollment_id' => $this->enrollment_id,
            'course_title' => $this->whenLoaded('enrollment', fn () => $this->enrollment->group->course->title),
            'group_code' => $this->whenLoaded('enrollment', fn () => $this->enrollment->group->code),
            'sequence' => $this->sequence,
            'amount_minor' => $this->amount_minor,
            'currency' => $this->currency->value,
            'amount_label' => $this->formattedAmount(),
            'due_date' => $this->due_date->toDateString(),
            'paid_at' => $this->paid_at?->toIso8601String(),
            'payment_method' => $this->payment_method?->value,
            'payment_method_label' => $this->payment_method?->label(),
            'receipt_no' => $this->isPaid() ? $this->receipt_no : null,
            'state' => $state->value,
            'state_label' => $state->label(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
