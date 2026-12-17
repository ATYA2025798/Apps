<?php

namespace App\Http\Resources;

use App\Models\QuarterlyReport;
use App\Support\OrphanPrivacy;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin QuarterlyReport */
class ReportResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'period' => $this->period,
            'orphan_id' => $this->orphan_id,
            'orphan_name' => OrphanPrivacy::name($this->orphan),
            'generated_at' => $this->generated_at->toIso8601String(),
            'pdf_url' => route('api.sponsor.report', $this->id),
        ];
    }
}
