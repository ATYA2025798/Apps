<?php

namespace App\Http\Resources;

use App\Models\Payment;
use App\Support\Period;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** A payment waiting to be handed to the family. @mixin Payment */
class DuePaymentResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $orphan = $this->sponsorship->orphan;

        return [
            'payment_id' => $this->id,
            'sponsorship_id' => $this->sponsorship_id,
            'period_month' => $this->period_month,
            'period_label' => Period::arabicMonth($this->period_month),
            'amount_ils_minor' => $this->amount_ils_minor,
            'amount_ils' => $this->formattedIls(),
            'is_shared' => $this->sponsorship->isShared(),
            'orphan' => [
                'id' => $orphan->id,
                'code' => $orphan->code,
                'full_name' => $orphan->full_name,
                'privacy_level' => $orphan->privacy_level->value,
                'guardian_name' => $orphan->guardian->name,
                'guardian_phone' => $orphan->guardian->phone,
                'region' => $orphan->guardian->region,
                'address' => $orphan->guardian->address,
            ],
        ];
    }
}
