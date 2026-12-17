<?php

namespace App\Queries;

use App\Models\Delivery;
use App\Models\Payment;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;

/**
 * Payments that are "due for delivery": paid for the given month, orphan assigned to the agent
 * (or any agent when $agent is null), and without a delivery that is pending/uploaded/approved.
 * A rejected delivery makes the payment due again.
 */
class DueDeliveriesQuery
{
    /** @return Builder<Payment> */
    public function build(string $month, ?User $agent = null): Builder
    {
        return Payment::query()
            ->with(['sponsorship.orphan.guardian', 'sponsorship.sponsor'])
            ->where('period_month', $month)
            ->whereHas('sponsorship.orphan', function (Builder $q) use ($agent) {
                if ($agent) {
                    $q->where('agent_id', $agent->id);
                }
            })
            ->whereDoesntHave('deliveries', fn (Builder $q) => $q->whereIn('status', Delivery::BLOCKING_STATUSES))
            ->orderBy('id');
    }
}
