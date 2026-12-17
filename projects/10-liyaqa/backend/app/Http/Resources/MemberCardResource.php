<?php

namespace App\Http\Resources;

use App\Models\Member;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * The member's own card (includes his QR token — only ever returned to himself or reception).
 *
 * @mixin Member
 */
class MemberCardResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'membership_no' => $this->membership_no,
            'name' => $this->name,
            'phone' => $this->phone,
            'gender' => $this->gender->value,
            'section' => ['id' => $this->section_id, 'name' => $this->section?->name, 'kind' => $this->section?->kind->value],
            'qr_token' => $this->qr_token,
            'photo_url' => $this->photoUrl(),
        ];
    }
}
