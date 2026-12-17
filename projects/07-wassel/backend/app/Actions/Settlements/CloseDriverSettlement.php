<?php

namespace App\Actions\Settlements;

use App\Enums\DriverSettlementStatus;
use App\Exceptions\BusinessRuleException;
use App\Models\DriverSettlement;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/** End of day: the driver hands over the cash, the dispatcher enters the amount received, the system computes the difference. */
class CloseDriverSettlement
{
    public function __construct(private DriverCustody $custody) {}

    public function handle(DriverSettlement $settlement, int $received, User $actor, ?string $notes = null): DriverSettlement
    {
        if ($received < 0) {
            throw new BusinessRuleException(__('wassel.errors.amount_negative'), 'received_amount');
        }

        return DB::transaction(function () use ($settlement, $received, $actor, $notes) {
            $s = DriverSettlement::query()->lockForUpdate()->findOrFail($settlement->id);
            if ($s->status !== DriverSettlementStatus::Open) {
                throw new BusinessRuleException(__('wassel.errors.settlement_closed'), 'status');
            }
            $this->custody->recalculate($s);
            $s->forceFill([
                'received_amount' => $received,
                'difference' => $received - $s->expected_handover,
                'status' => DriverSettlementStatus::Closed,
                'closed_by' => $actor->id,
                'closed_at' => now(),
                'notes' => $notes ?? $s->notes,
            ])->save();

            return $s;
        });
    }
}
