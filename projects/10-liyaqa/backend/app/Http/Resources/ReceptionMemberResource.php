<?php

namespace App\Http\Resources;

use App\Models\Member;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Offline scanner mirror of a member: everything the door rule needs (see App\Domain\AccessRules).
 * Subscriptions = non-cancelled ones still relevant (ended at most 60 days ago or later) + cancelled ones covering today.
 *
 * @mixin Member
 */
class ReceptionMemberResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'membership_no' => $this->membership_no,
            'name' => $this->name,
            'phone' => $this->phone,
            'gender' => $this->gender->value,
            'section_id' => $this->section_id,
            'qr_token' => $this->qr_token,
            'photo_url' => $this->photoUrl(),
            'is_active' => $this->is_active && ! $this->trashed(),
            'deleted' => $this->trashed(),
            'subscriptions' => $this->subscriptions->map(fn ($s) => $s->snapshot() + ['plan' => $s->plan?->name])->values(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
