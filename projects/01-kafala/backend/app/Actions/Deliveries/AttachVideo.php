<?php

namespace App\Actions\Deliveries;

use App\Enums\DeliveryStatus;
use App\Exceptions\BusinessRuleException;
use App\Models\Delivery;
use App\Models\User;
use App\Models\Video;

/**
 * Links a finished tus upload to a delivery → status "uploaded" (awaiting review).
 * Idempotent: attaching the same video twice is a no-op.
 */
class AttachVideo
{
    public function handle(User $agent, Delivery $delivery, string $uploadId): Delivery
    {
        $video = Video::query()->where('upload_id', $uploadId)->first();
        if (! $video || $video->uploaded_by !== $agent->id) {
            throw new BusinessRuleException(__('kafala.errors.video_not_found'), 'upload_id');
        }
        if (! $video->isComplete()) {
            throw new BusinessRuleException(__('kafala.errors.video_incomplete'), 'upload_id');
        }
        if ($delivery->video_id === $video->id) {
            return $delivery;
        }
        // Refused only because its video had not arrived: the late video is welcome unless the delivery was redone meanwhile.
        $late = $delivery->status === DeliveryStatus::Rejected && $delivery->video_id === null
            && ! Delivery::query()->where('payment_id', $delivery->payment_id)->whereIn('status', Delivery::BLOCKING_STATUSES)->exists();
        if (! $late && ! in_array($delivery->status, [DeliveryStatus::PendingUpload, DeliveryStatus::Uploaded], true)) {
            throw new BusinessRuleException(__('kafala.errors.delivery_locked'), 'status');
        }
        $usedElsewhere = Delivery::query()->where('video_id', $video->id)->whereKeyNot($delivery->id)->exists();
        if ($usedElsewhere) {
            throw new BusinessRuleException(__('kafala.errors.video_in_use'), 'upload_id');
        }

        $delivery->update(['video_id' => $video->id, 'status' => DeliveryStatus::Uploaded]
            + ($late ? ['rejection_reason' => null, 'reviewed_by' => null, 'reviewed_at' => null] : []));

        return $delivery;
    }
}
