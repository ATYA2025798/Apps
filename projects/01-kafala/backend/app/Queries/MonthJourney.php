<?php

namespace App\Queries;

use App\Enums\DeliveryStatus;
use App\Models\Delivery;
use App\Models\Payment;
use Illuminate\Database\Eloquent\Builder;

/**
 * Where every payment of a month has got to. Each payment is counted once, at the furthest station it reached:
 * to deliver → video to upload → to review → link not opened → watched by the sponsor.
 */
class MonthJourney
{
    public const STATIONS = ['deliver', 'upload', 'review', 'unopened', 'watched'];

    /** @return array{deliver:int, upload:int, review:int, unopened:int, watched:int, rejected:int, total:int} */
    public function get(string $month): array
    {
        $payments = Payment::query()->where('period_month', $month);
        $with = fn (DeliveryStatus $status) => (clone $payments)->whereHas('deliveries', fn (Builder $q) => $q->where('status', $status));
        $seen = fn (Builder $q) => $q->where('status', DeliveryStatus::Approved)->whereHas('shareLink', fn (Builder $l) => $l->whereNotNull('first_viewed_at'));

        $total = (clone $payments)->count();
        $watched = (clone $payments)->whereHas('deliveries', $seen)->count();
        $approved = $with(DeliveryStatus::Approved)->count();
        $review = $with(DeliveryStatus::Uploaded)->count();
        $upload = $with(DeliveryStatus::PendingUpload)->count();

        return [
            'deliver' => max(0, $total - $approved - $review - $upload),
            'upload' => $upload,
            'review' => $review,
            'unopened' => $approved - $watched,
            'watched' => $watched,
            // A rejected video sends the payment back to the first station.
            'rejected' => (clone $payments)->whereHas('deliveries', fn (Builder $q) => $q->where('status', DeliveryStatus::Rejected))
                ->whereDoesntHave('deliveries', fn (Builder $q) => $q->whereIn('status', Delivery::BLOCKING_STATUSES))->count(),
            'total' => $total,
        ];
    }
}
