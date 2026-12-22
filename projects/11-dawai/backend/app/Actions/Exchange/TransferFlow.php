<?php

namespace App\Actions\Exchange;

use App\Actions\Patient\NotifyAvailability;
use App\Actions\Stock\MoveStock;
use App\Enums\MovementType;
use App\Enums\OfferStatus;
use App\Enums\TransferStatus;
use App\Exceptions\BusinessRuleException;
use App\Models\Batch;
use App\Models\ExchangeOffer;
use App\Models\TransferRequest;
use App\Models\User;
use App\Support\Clock;
use Illuminate\Support\Facades\DB;

/**
 * The exchange life-cycle between two pharmacies:
 *   request (buyer) → accept (seller: reserves the packs) | reject → ship (seller: transfer_out)
 *   → receive (buyer: new batch with the SAME batch number and expiry + transfer_in).
 *   cancel (buyer, before shipping: releases any reservation).
 */
class TransferFlow
{
    public function __construct(private MoveStock $move, private NotifyAvailability $notify) {}

    public function request(User $buyer, ExchangeOffer $offer, int $qty, ?string $note = null): TransferRequest
    {
        return DB::transaction(function () use ($buyer, $offer, $qty, $note) {
            $offer = ExchangeOffer::query()->lockForUpdate()->findOrFail($offer->id);
            if (! $buyer->isStaff()) {
                throw new BusinessRuleException(__('dawai.errors.staff_only'), 'offer');
            }
            if ($offer->samePharmacyAs($buyer)) {
                throw new BusinessRuleException(__('dawai.errors.own_offer'), 'offer');
            }
            if (! ExchangeOffer::query()->whereKey($offer->id)->openOnBoard()->exists()) {
                throw new BusinessRuleException(__('dawai.errors.offer_closed'), 'offer');
            }
            if ($qty < 1 || $qty > $offer->quantity) {
                throw new BusinessRuleException(__('dawai.errors.request_qty', ['max' => $offer->quantity]), 'quantity');
            }

            return TransferRequest::query()->create([
                'offer_id' => $offer->id,
                'from_pharmacy_id' => $offer->pharmacy_id,
                'to_pharmacy_id' => $buyer->pharmacy_id,
                'quantity' => $qty,
                'status' => TransferStatus::Requested,
                'requested_by' => $buyer->id,
                'note' => $note,
            ]);
        });
    }

    /** Seller accepts: the packs are reserved on the batch and taken off the offer. */
    public function accept(User $seller, TransferRequest $t): TransferRequest
    {
        return DB::transaction(function () use ($seller, $t) {
            $t = $this->lockFor($t, $seller, 'from_pharmacy_id', TransferStatus::Requested);
            $offer = ExchangeOffer::query()->lockForUpdate()->findOrFail($t->offer_id);
            $batch = Batch::query()->lockForUpdate()->findOrFail($offer->batch_id);
            // The request may be days old: re-check that the offer is still on the board and the lot still meets the
            // minimum days to expiry before reserving anything.
            if (! ExchangeOffer::query()->whereKey($offer->id)->openOnBoard()->exists()) {
                throw new BusinessRuleException(__('dawai.errors.offer_closed'), 'offer');
            }
            $minDays = (int) config('dawai.exchange_min_days_to_expiry');
            if ($batch->expiry_date->lt(Clock::today()->addDays($minDays))) {
                throw new BusinessRuleException(__('dawai.errors.offer_too_close_to_expiry', ['days' => $minDays]), 'offer');
            }
            if ($batch->isExpired() || $t->quantity > $offer->quantity || $t->quantity > $batch->available()) {
                throw new BusinessRuleException(__('dawai.errors.cannot_reserve', ['available' => min($offer->quantity, $batch->available())]), 'quantity');
            }
            $batch->increment('reserved_qty', $t->quantity);
            $offer->quantity -= $t->quantity;
            if ($offer->quantity === 0) {
                $offer->status = OfferStatus::Reserved;
            }
            $offer->save();
            $t->update(['status' => TransferStatus::Accepted, 'accepted_at' => now()]);

            return $t;
        });
    }

    public function reject(User $seller, TransferRequest $t, ?string $note = null): TransferRequest
    {
        return DB::transaction(function () use ($seller, $t, $note) {
            $t = $this->lockFor($t, $seller, 'from_pharmacy_id', TransferStatus::Requested);
            $t->update(['status' => TransferStatus::Rejected, 'note' => $note ?? $t->note]);

            return $t;
        });
    }

    /** Buyer withdraws before shipping. An accepted request gives its packs back to the offer. */
    public function cancel(User $buyer, TransferRequest $t): TransferRequest
    {
        return DB::transaction(function () use ($buyer, $t) {
            $t = $this->lockFor($t, $buyer, 'to_pharmacy_id', TransferStatus::Requested, TransferStatus::Accepted);
            if ($t->status === TransferStatus::Accepted) {
                $offer = ExchangeOffer::query()->lockForUpdate()->findOrFail($t->offer_id);
                $batch = Batch::query()->lockForUpdate()->findOrFail($offer->batch_id);
                $batch->reserved_qty = max(0, $batch->reserved_qty - $t->quantity);
                $batch->save();
                $offer->quantity += $t->quantity;
                if ($offer->status === OfferStatus::Reserved) {
                    $offer->status = OfferStatus::Open;
                }
                $offer->save();
            }
            $t->update(['status' => TransferStatus::Cancelled]);

            return $t;
        });
    }

    /** Seller hands the packs over: reserved stock leaves the batch (transfer_out). */
    public function ship(User $seller, TransferRequest $t): TransferRequest
    {
        return DB::transaction(function () use ($seller, $t) {
            $t = $this->lockFor($t, $seller, 'from_pharmacy_id', TransferStatus::Accepted);
            $offer = ExchangeOffer::query()->findOrFail($t->offer_id);
            $batch = Batch::query()->lockForUpdate()->findOrFail($offer->batch_id);
            if ($batch->isExpired()) {
                throw new BusinessRuleException(__('dawai.errors.batch_expired', ['batch' => $batch->batch_no]), 'batch');
            }
            $batch->reserved_qty = max(0, $batch->reserved_qty - $t->quantity);
            $this->move->handle($batch, MovementType::TransferOut, -$t->quantity, $seller, __('dawai.notes.transfer_to', ['id' => $t->id]), $t);
            $t->update(['status' => TransferStatus::Shipped, 'shipped_at' => now()]);

            return $t;
        });
    }

    /** Buyer receives: a new batch in the buyer's pharmacy with the same batch number + expiry (transfer_in). */
    public function receive(User $buyer, TransferRequest $t): TransferRequest
    {
        $t = DB::transaction(function () use ($buyer, $t) {
            $t = $this->lockFor($t, $buyer, 'to_pharmacy_id', TransferStatus::Shipped);
            $offer = ExchangeOffer::query()->lockForUpdate()->findOrFail($t->offer_id);
            $source = Batch::withTrashed()->findOrFail($offer->batch_id);

            $batch = Batch::query()->where('pharmacy_id', $t->to_pharmacy_id)->where('medicine_id', $source->medicine_id)
                ->where('batch_no', $source->batch_no)->whereDate('expiry_date', $source->expiry_date->toDateString())
                ->lockForUpdate()->first()
                ?? Batch::query()->create([
                    'pharmacy_id' => $t->to_pharmacy_id,
                    'medicine_id' => $source->medicine_id,
                    'batch_no' => $source->batch_no,
                    'expiry_date' => $source->expiry_date->toDateString(),
                    'quantity' => 0,
                    'purchase_price_minor' => $offer->price_minor,
                    'sale_price_minor' => $source->sale_price_minor,
                    'supplier' => $t->fromPharmacy?->name,
                ]);
            $this->move->handle($batch, MovementType::TransferIn, $t->quantity, $buyer, __('dawai.notes.transfer_from', ['id' => $t->id]), $t);
            $t->update(['status' => TransferStatus::Received, 'received_at' => now(), 'received_batch_id' => $batch->id]);

            if ($offer->quantity === 0 && $offer->requests()->pending()->doesntExist()) {
                $offer->update(['status' => OfferStatus::Closed]);
            }

            return $t;
        });

        $batch = $t->receivedBatch;
        $this->notify->handle($batch->pharmacy, $batch->medicine);

        return $t->refresh();
    }

    private function lockFor(TransferRequest $t, User $user, string $side, TransferStatus ...$allowed): TransferRequest
    {
        $t = TransferRequest::query()->lockForUpdate()->findOrFail($t->id);
        if (! $user->isStaff() || (int) $t->{$side} !== (int) $user->pharmacy_id) {
            throw new BusinessRuleException(__('dawai.errors.not_your_transfer'), 'transfer');
        }
        if (! in_array($t->status, $allowed, true)) {
            throw new BusinessRuleException(__('dawai.errors.bad_transfer_state', ['status' => $t->status->label()]), 'status');
        }

        return $t;
    }
}
