<?php

namespace App\Actions\Stock;

use App\Actions\Patient\NotifyAvailability;
use App\Enums\MovementType;
use App\Exceptions\BusinessRuleException;
use App\Models\Batch;
use App\Models\Medicine;
use App\Models\StockMovement;
use App\Models\User;
use App\Support\Clock;
use Carbon\CarbonImmutable;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;

/**
 * Goods receipt: medicine + batch number + expiry + quantity + prices.
 * Same pharmacy + medicine + batch number + expiry → tops up that batch; otherwise a new batch.
 * Idempotent by client_uuid (offline receipts). Expired goods cannot be received.
 *
 * @return array{batch: Batch, duplicate: bool}
 */
class ReceiveBatch
{
    public function __construct(private MoveStock $move, private NotifyAvailability $notify) {}

    /** @param array{medicine_id:int, batch_no:string, expiry_date:string, quantity:int, purchase_price_minor:int, sale_price_minor:int, supplier?:?string, client_uuid?:?string} $data */
    public function handle(User $user, array $data): array
    {
        $pharmacyId = $user->pharmacy_id ?? throw new BusinessRuleException(__('dawai.errors.no_pharmacy'), 'pharmacy');
        $uuid = $data['client_uuid'] ?? null;
        if ($uuid && ($prev = StockMovement::query()->where('client_uuid', $uuid)->first())) {
            if ((int) $prev->pharmacy_id !== (int) $pharmacyId) {
                throw new BusinessRuleException(__('dawai.errors.uuid_conflict'), 'client_uuid');
            }

            return ['batch' => $prev->batch, 'duplicate' => true];
        }

        $expiry = CarbonImmutable::parse($data['expiry_date'])->startOfDay();
        if ($expiry->lt(Clock::today())) {
            throw new BusinessRuleException(__('dawai.errors.receive_expired'), 'expiry_date');
        }
        $qty = (int) $data['quantity'];
        if ($qty <= 0) {
            throw new BusinessRuleException(__('dawai.errors.zero_quantity'), 'quantity');
        }
        $medicine = Medicine::query()->findOrFail($data['medicine_id']);

        try {
            $batch = $this->receive($user, $pharmacyId, $data, $expiry, $qty, $medicine, $uuid);
        } catch (UniqueConstraintViolationException $e) {
            // Same client_uuid sent twice at once: the unique index stopped the second; answer it as a duplicate.
            $prev = $uuid ? StockMovement::query()->where('client_uuid', $uuid)->first() : null;
            if (! $prev) {
                throw $e;
            }
            if ((int) $prev->pharmacy_id !== (int) $pharmacyId) {
                throw new BusinessRuleException(__('dawai.errors.uuid_conflict'), 'client_uuid');
            }

            return ['batch' => $prev->batch, 'duplicate' => true];
        }

        $this->notify->handle($batch->pharmacy, $medicine);

        return ['batch' => $batch->refresh(), 'duplicate' => false];
    }

    /** @param array<string, mixed> $data */
    private function receive(User $user, int $pharmacyId, array $data, CarbonImmutable $expiry, int $qty, Medicine $medicine, ?string $uuid): Batch
    {
        return DB::transaction(function () use ($user, $pharmacyId, $data, $expiry, $qty, $medicine, $uuid) {
            $batch = Batch::query()->where('pharmacy_id', $pharmacyId)->where('medicine_id', $medicine->id)
                ->where('batch_no', $data['batch_no'])->whereDate('expiry_date', $expiry->toDateString())
                ->lockForUpdate()->first();

            if (! $batch) {
                $batch = Batch::query()->create([
                    'pharmacy_id' => $pharmacyId,
                    'medicine_id' => $medicine->id,
                    'batch_no' => $data['batch_no'],
                    'expiry_date' => $expiry->toDateString(),
                    'quantity' => 0,
                    'purchase_price_minor' => (int) $data['purchase_price_minor'],
                    'sale_price_minor' => (int) $data['sale_price_minor'],
                    'supplier' => $data['supplier'] ?? null,
                ]);
            } elseif ($user->can('update', $batch)) {
                // Topping up an existing lot: only someone allowed to edit the batch (the owner) may change its prices.
                $batch->fill([
                    'purchase_price_minor' => (int) $data['purchase_price_minor'],
                    'sale_price_minor' => (int) $data['sale_price_minor'],
                    'supplier' => $data['supplier'] ?? $batch->supplier,
                ]);
            }

            $this->move->handle($batch, MovementType::Receive, $qty, $user, $data['supplier'] ?? null, null, $uuid);

            return $batch;
        });
    }
}
