<?php

namespace App\Http\Resources;

use App\Models\PublicReport;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin PublicReport */
class ReportResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'title' => $this->title,
            'period_from' => $this->period_from->toDateString(),
            'period_to' => $this->period_to->toDateString(),
            'url' => $this->url(),
            'personal' => $this->donor_id !== null,
            'summary' => $this->when(isset($this->summary), fn () => $this->summary),
        ];
    }
}
