<?php

namespace App\Actions\Stock;

use App\Enums\MovementType;
use App\Enums\OfferStatus;
use App\Enums\TransferStatus;
use App\Models\Batch;
use App\Models\ExchangeOffer;
use App\Models\TransferRequest;
use App\Support\Clock;
use Illuminate\Support\Facades\DB;

/**
 * Daily job: every batch past its expiry date with stock left gets an automatic "expire" movement to zero,
 * its open exchange offers are closed and unshipped transfers cancelled (reservation released).
 *
 * @return int number of batches expired
 */
class ExpireBatches
{
    public function __construct(private MoveStock $move) {}

    public function handle(): int
    {
        $count = 0;
        $ids = Batch::query()->whereDate('expiry_date', '<', Clock::today()->toDateString())->where('quantity', '>', 0)->pluck('id');
        foreach ($ids as $id) {
            DB::transaction(function () use ($id, &$count) {
                $batch = Batch::query()->lockForUpdate()->find($id);
                if (! $batch || $batch->quantity <= 0) {
                    return;
                }
                $offerIds = ExchangeOffer::query()->where('batch_id', $batch->id)->pluck('id');
                TransferRequest::query()->whereIn('offer_id', $offerIds)
                    ->whereIn('status', [TransferStatus::Requested->value, TransferStatus::Accepted->value])
                    ->update(['status' => TransferStatus::Cancelled->value, 'note' => __('dawai.notes.batch_expired')]);
                ExchangeOffer::query()->whereIn('id', $offerIds)->where('status', '!=', OfferStatus::Closed->value)
                    ->update(['status' => OfferStatus::Closed->value]);
                $batch->reserved_qty = 0;
                $this->move->handle($batch, MovementType::Expire, -$batch->quantity, null, __('dawai.notes.auto_expire'));
                $count++;
            });
        }

        return $count;
    }
}
