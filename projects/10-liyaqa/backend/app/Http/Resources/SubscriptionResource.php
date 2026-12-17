<?php

namespace App\Http\Resources;

use App\Models\Subscription;
use App\Support\Clock;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Subscription */
class SubscriptionResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $today = Clock::today();
        $running = in_array($this->status->value, ['active', 'frozen'], true) && $this->end_date >= $today;

        return [
            'id' => $this->id,
            'plan' => ['id' => $this->plan_id, 'name' => $this->plan?->name, 'duration_days' => $this->plan?->duration_days],
            'status' => $this->status->value,
            'status_label' => $this->status->label(),
            'start_date' => $this->start_date,
            'end_date' => $this->end_date,
            'days_left' => $running ? $this->daysLeft($today) : 0,
            'frozen_days_used' => $this->frozen_days_used,
            'max_freeze_days' => $this->plan?->max_freeze_days,
            'freezes' => $this->freezes->map(fn ($f) => ['from' => $f->from_date, 'to' => $f->to_date, 'days' => $f->days])->values(),
            'class_credits' => $this->credits(),
            'currency' => $this->currency->value,
            'due_minor' => $this->dueMinor(),
            'balance_minor' => max(0, $this->balanceMinor()),
        ];
    }
}
