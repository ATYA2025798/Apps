<?php

namespace App\Actions\Exchange;

use App\Enums\OfferStatus;
use App\Enums\TransferStatus;
use App\Exceptions\BusinessRuleException;
use App\Models\ExchangeOffer;
use App\Models\User;

/** The seller withdraws an offer. Pending (not yet accepted) requests are rejected; accepted ones keep their reservation. */
class CloseOffer
{
    public function handle(User $user, ExchangeOffer $offer): ExchangeOffer
    {
        if (! $offer->samePharmacyAs($user)) {
            throw new BusinessRuleException(__('dawai.errors.not_your_batch'), 'offer');
        }
        $offer->requests()->where('status', TransferStatus::Requested->value)->update(['status' => TransferStatus::Rejected->value]);
        $offer->update(['status' => OfferStatus::Closed]);

        return $offer;
    }
}
