<?php

namespace App\Actions\Deliveries;

use App\Actions\Sharing\CreateShareLink;
use App\Enums\DeliveryStatus;
use App\Enums\SessionStatus;
use App\Exceptions\BusinessRuleException;
use App\Models\Delivery;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Flow 5: officer reviews the delivery video.
 *  - only "uploaded" deliveries (with a video) can be reviewed;
 *  - approve → a share link is created for the sponsor;
 *  - reject → a reason is mandatory and the payment becomes due again;
 *  - when every delivery of the session is reviewed, the session becomes "reviewed".
 */
class ReviewDelivery
{
    public function __construct(private CreateShareLink $createShareLink) {}

    public function approve(Delivery $delivery, User $reviewer): Delivery
    {
        $this->guard($delivery);

        return DB::transaction(function () use ($delivery, $reviewer) {
            $delivery->update([
                'status' => DeliveryStatus::Approved,
                'reviewed_by' => $reviewer->id,
                'reviewed_at' => now(),
                'rejection_reason' => null,
            ]);
            $this->createShareLink->handle($delivery);
            $this->closeSessionIfDone($delivery);

            return $delivery->refresh();
        });
    }

    public function reject(Delivery $delivery, User $reviewer, string $reason): Delivery
    {
        $this->guard($delivery);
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
