<?php

namespace App\Actions\Settlements;

use App\Enums\MerchantSettlementStatus;
use App\Exceptions\BusinessRuleException;
use App\Models\MerchantSettlement;

class MarkMerchantSettlementPaid
{
    public function handle(MerchantSettlement $s, ?string $reference = null): MerchantSettlement
    {
        if ($s->status === MerchantSettlementStatus::Paid) {
            throw new BusinessRuleException(__('wassel.errors.already_paid'), 'status');
        }
        $s->forceFill(['status' => MerchantSettlementStatus::Paid, 'paid_at' => now(), 'payment_reference' => $reference])->save();

        return $s;
    }
}
