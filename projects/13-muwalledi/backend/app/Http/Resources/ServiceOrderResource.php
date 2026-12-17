<?php

namespace App\Http\Resources;

use App\Models\ServiceOrder;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin ServiceOrder */
class ServiceOrderResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'type' => $this->type->value,
            'type_label' => $this->type->label(),
            'status' => $this->status->value,
            'reason' => $this->reason,
            'fee_minor' => $this->fee_minor,
            'subscriber' => [
                'id' => $this->subscriber->id,
                'account_no' => $this->subscriber->account_no,
                'name' => $this->subscriber->name,
                'address' => $this->subscriber->address,
                'line' => $this->subscriber->line?->name,
                'status' => $this->subscriber->status->value,
            ],
            'done_at' => $this->done_at?->toIso8601String(),
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
