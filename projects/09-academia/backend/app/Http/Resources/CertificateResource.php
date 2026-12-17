<?php

namespace App\Http\Resources;

use App\Models\Certificate;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Certificate */
class CertificateResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $group = $this->enrollment->group;

        return [
            'id' => $this->id,
            'serial' => $this->serial,
            'course_title' => $group->course->title,
            'group_code' => $group->code,
            'duration_hours' => $group->course->duration_hours,
            'attendance_pct' => $this->attendance_pct,
            'grade_pct' => $this->grade_pct,
            'issued_at' => $this->issued_at->toIso8601String(),
            'revoked' => $this->isRevoked(),
            'revoked_at' => $this->revoked_at?->toIso8601String(),
            'verify_url' => $this->verifyUrl(),
            'pdf_url' => url('/api/v1/me/certificates/'.$this->id.'/pdf'),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
