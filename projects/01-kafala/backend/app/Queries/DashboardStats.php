<?php

namespace App\Queries;

use App\Enums\DeliveryStatus;
use App\Enums\OrphanStatus;
use App\Enums\SponsorshipStatus;
use App\Models\Delivery;
use App\Models\Orphan;
use App\Models\Payment;
use App\Models\ShareLink;
use App\Models\Sponsorship;
use App\Support\Period;

/** Numbers for the dashboard counters (spec §5). */
class DashboardStats
{
    /** @return array{waiting:int, active:int, unpaid:int, month_done:int, month_left:int, pending_review:int, not_viewed:int} */
    public function get(?string $month = null): array
    {
        $month ??= Period::currentMonth();
        $paidThisMonth = Payment::query()->where('period_month', $month)->count();
        $done = Delivery::query()->where('period_month', $month)->whereIn('status', Delivery::BLOCKING_STATUSES)->distinct()->count('payment_id');

        return [
            'waiting' => Orphan::query()->where('status', OrphanStatus::Waiting)->whereNotNull('documents_reviewed_at')->count(),
            'active' => Sponsorship::query()->where('status', SponsorshipStatus::Active)->count(),
            'unpaid' => Sponsorship::query()->unpaidFor($month)->count(),
            'month_done' => $done,
            'month_left' => max(0, $paidThisMonth - $done),
            'pending_review' => Delivery::query()->where('status', DeliveryStatus::Uploaded)->count(),
            'not_viewed' => ShareLink::query()->whereNull('first_viewed_at')
                ->whereHas('delivery', fn ($q) => $q->where('status', DeliveryStatus::Approved))->count(),
        ];
    }
}
