<?php

namespace App\Http\Resources;

use App\Actions\Cash\ExpectedCash;
use App\Models\CashSession;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin CashSession */
class CashSessionResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'user_id' => $this->user_id,
            'opened_at' => $this->opened_at->toIso8601String(),
            'closed_at' => $this->closed_at?->toIso8601String(),
            'opening_minor' => $this->opening_minor,
            'expected_minor' => $this->expected_minor ?? app(ExpectedCash::class)->handle($this->resource),
            'counted_minor' => $this->counted_minor,
            'difference_minor' => $this->difference_minor,
            'sales_count' => $this->sales()->count(),
            'note' => $this->note,
        ];
    }
}
