<?php

namespace App\Actions\Exchange;

use App\Enums\OfferReason;
use App\Enums\OfferStatus;
use App\Exceptions\BusinessRuleException;
use App\Models\Batch;
use App\Models\ExchangeOffer;
use App\Models\User;
use App\Support\Clock;
use Carbon\CarbonImmutable;

/**
 * Put part of a batch on the exchange board. Rules: own batch, expiring at least 30 days from today,
 * quantity ≤ sellable stock minus what other open offers on that batch already show, and the offer
 * ends no later than 30 days before the batch expiry.
 */
class CreateOffer
{
    /** @param array{batch_id:int, quantity:int, price_minor:int, reason:string, expires_on?:?string, note?:?string} $data */
    public function handle(User $user, array $data): ExchangeOffer
    {
        $batch = Batch::query()->find($data['batch_id']);
        if (! $batch || ! $batch->samePharmacyAs($user)) {
            throw new BusinessRuleException(__('dawai.errors.not_your_batch'), 'batch_id');
        }
        $minDays = (int) config('dawai.exchange_min_days_to_expiry');
        $lastDay = CarbonImmutable::parse($batch->expiry_date)->subDays($minDays);
        if ($lastDay->lt(Clock::today())) {
            throw new BusinessRuleException(__('dawai.errors.offer_too_close_to_expiry', ['days' => $minDays]), 'batch_id');
        }
        $qty = (int) $data['quantity'];
        $offered = (int) ExchangeOffer::query()->where('batch_id', $batch->id)->where('status', OfferStatus::Open->value)->sum('quantity');
        $free = $batch->available() - $offered;
        if ($qty < 1 || $qty > $free) {
            throw new BusinessRuleException(__('dawai.errors.offer_qty', ['free' => max(0, $free)]), 'quantity');
        }
        $ends = isset($data['expires_on']) && $data['expires_on'] ? CarbonImmutable::parse($data['expires_on']) : $lastDay;
        if ($ends->gt($lastDay) || $ends->lt(Clock::today())) {
            throw new BusinessRuleException(__('dawai.errors.offer_end', ['date' => $lastDay->toDateString()]), 'expires_on');
        }

        return ExchangeOffer::query()->create([
            'pharmacy_id' => $batch->pharmacy_id,
            'batch_id' => $batch->id,
            'quantity' => $qty,
            'price_minor' => (int) $data['price_minor'],
            'reason' => $data['reason'] instanceof OfferReason ? $data['reason'] : OfferReason::from($data['reason']),
            'expires_on' => $ends->toDateString(),
            'status' => OfferStatus::Open,
            'note' => $data['note'] ?? null,
        ]);
    }
}
