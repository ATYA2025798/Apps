<?php

namespace App\Actions\Deliveries;

use App\Actions\Sharing\CreateShareLink;
use App\Enums\DeliveryStatus;
use App\Enums\SessionStatus;
use App\Enums\VideoStatus;
use App\Exceptions\BusinessRuleException;
use App\Models\Delivery;
use App\Models\User;
use App\Notifications\VideoReady;
use Illuminate\Support\Facades\DB;

/**
 * Flow 5: officer reviews the delivery video.
 *  - only "uploaded" deliveries (with a video) can be reviewed; one still waiting for its video can only be rejected;
 *  - approve → a share link is created for the sponsor and their phone rings (refused when the video file is unreadable);
 *  - reject → a reason is mandatory and the payment becomes due again;
 *  - when every delivery of the session is reviewed, the session becomes "reviewed".
 */
class ReviewDelivery
{
    public function __construct(private CreateShareLink $createShareLink) {}

    public function approve(Delivery $delivery, User $reviewer): Delivery
    {
        $this->guard($delivery);
        // A file ffprobe could not read is not a proof of delivery: it can only be rejected (sponsor would get a dead link).
        if ($delivery->video?->processing_status === VideoStatus::Failed) {
            throw new BusinessRuleException(__('kafala.errors.video_unreadable'), 'status');
        }

        return DB::transaction(function () use ($delivery, $reviewer) {
            $delivery->update([
                'status' => DeliveryStatus::Approved,
                'reviewed_by' => $reviewer->id,
                'reviewed_at' => now(),
                'rejection_reason' => null,
            ]);
            $this->createShareLink->handle($delivery);
            $this->closeSessionIfDone($delivery);
            // The sponsor can watch from this moment: processing only adds the duration and a thumbnail.
            $delivery->sponsorship?->sponsor?->user?->notify(new VideoReady($delivery));

            return $delivery->refresh();
        });
    }

    public function reject(Delivery $delivery, User $reviewer, string $reason): Delivery
    {
        if ($delivery->status !== DeliveryStatus::PendingUpload) {
            $this->guard($delivery);
        }
        if (trim($reason) === '') {
            throw new BusinessRuleException(__('kafala.errors.rejection_reason_required'), 'reason');
        }

        return DB::transaction(function () use ($delivery, $reviewer, $reason) {
            $delivery->update([
                'status' => DeliveryStatus::Rejected,
                'reviewed_by' => $reviewer->id,
                'reviewed_at' => now(),
                'rejection_reason' => trim($reason),
            ]);
            $this->closeSessionIfDone($delivery);

            return $delivery->refresh();
        });
    }

    private function guard(Delivery $delivery): void
    {
        if ($delivery->status !== DeliveryStatus::Uploaded || $delivery->video_id === null) {
            throw new BusinessRuleException(__('kafala.errors.not_reviewable'), 'status');
        }
    }

    private function closeSessionIfDone(Delivery $delivery): void
    {
        $session = $delivery->session;
        $pending = $session->deliveries()
            ->whereIn('status', [DeliveryStatus::PendingUpload->value, DeliveryStatus::Uploaded->value])
            ->exists();
        if (! $pending) {
            $session->update(['status' => SessionStatus::Reviewed]);
        }
    }
}
