<?php

namespace App\Actions\Dispense;

use App\Actions\Stock\MoveStock;
use App\Enums\ConflictKind;
use App\Enums\MovementType;
use App\Enums\PaymentMethod;
use App\Exceptions\BusinessRuleException;
use App\Models\Batch;
use App\Models\Dispense;
use App\Models\StockConflict;
use App\Models\StockMovement;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;

/**
 * Records one dispense (sale) with FEFO allocation on the server:
 *  - each line is taken from the pharmacy's unexpired batches, earliest expiry first, across as many batches as needed;
 *  - an expired batch is never dispensed — a line the app pinned to an expired batch is not taken from stock;
 *  - quantity never goes negative.
 * Online (created_offline = false): any shortfall or expired batch → the whole dispense is rejected (422).
 * Offline sync: the sale already happened, so it is accepted; stock is taken down to zero and every shortfall /
 * expired batch becomes a StockConflict for the owner to review. A line sold while its batch was still valid is not an
 * expired one, however late it is synced. Idempotent by client_uuid.
 *
 * @return array{dispense: Dispense, duplicate: bool}
 */
class RecordDispense
{
    public function __construct(private MoveStock $move) {}

    /** @param array<string, mixed> $data validated by DispenseRules */
    public function handle(User $pharmacist, array $data): array
    {
        $pharmacyId = $pharmacist->pharmacy_id ?? throw new BusinessRuleException(__('dawai.errors.no_pharmacy'), 'pharmacy');

        if ($existing = Dispense::withTrashed()->where('client_uuid', $data['client_uuid'])->first()) {
            if ((int) $existing->pharmacy_id !== (int) $pharmacyId) {
                throw new BusinessRuleException(__('dawai.errors.uuid_conflict'), 'client_uuid');
            }

            return ['dispense' => $existing->load('items', 'conflicts'), 'duplicate' => true];
        }

        $offline = (bool) ($data['created_offline'] ?? false);
        $items = $this->mergeLines($data['items']);

        try {
            $dispense = $this->record($pharmacist, $pharmacyId, $data, $offline, $items);
        } catch (UniqueConstraintViolationException $e) {
            // Two requests carrying the same client_uuid raced past the check above; the unique index stopped the second.
            $existing = Dispense::withTrashed()->where('client_uuid', $data['client_uuid'])->first();
            if (! $existing) {
                throw $e;
            }
            if ((int) $existing->pharmacy_id !== (int) $pharmacyId) {
                throw new BusinessRuleException(__('dawai.errors.uuid_conflict'), 'client_uuid');
            }

            return ['dispense' => $existing->load('items', 'conflicts'), 'duplicate' => true];
        }

        return ['dispense' => $dispense->load('items', 'conflicts'), 'duplicate' => false];
    }

    /** @param list<array{medicine_id:int, quantity:int, batch_id:?int, unit_price_minor:?int}> $items */
    private function record(User $pharmacist, int $pharmacyId, array $data, bool $offline, array $items): Dispense
    {
        $dispensedAt = CarbonImmutable::parse($data['dispensed_at'])->utc();
        if ($dispensedAt->isFuture()) {
            $dispensedAt = CarbonImmutable::now('UTC');
        }
        $soldOn = $dispensedAt->setTimezone(config('dawai.display_timezone'))->toDateString();

        return DB::transaction(function () use ($pharmacist, $pharmacyId, $data, $offline, $items, $dispensedAt, $soldOn) {
            $dispense = Dispense::query()->create([
                'pharmacy_id' => $pharmacyId,
                'pharmacist_id' => $pharmacist->id,
                'number' => $this->nextNumber($pharmacyId),
                'payment_method' => $data['payment_method'] ?? PaymentMethod::Cash->value,
                'with_prescription' => (bool) ($data['with_prescription'] ?? false),
                'client_uuid' => $data['client_uuid'],
                'created_offline' => $offline,
                'dispensed_at' => $dispensedAt,
            ]);

            $total = 0;
            $conflict = false;
            foreach ($items as $line) {
                $medicineId = (int) $line['medicine_id'];
                $want = (int) $line['quantity'];
                // The app's price is only a fallback for a line the server cannot price; batch prices are authoritative,
                // so a client can never record a sale below the pharmacy's own sale price.
                $clientPrice = $line['unit_price_minor'];
                $taken = 0;
                $lastPrice = null;

                // A line pinned (by the offline app) to a batch of ours that has expired: never dispensed.
                if (! empty($line['batch_id'])) {
                    $pinned = Batch::query()->where('pharmacy_id', $pharmacyId)->where('medicine_id', $medicineId)->find($line['batch_id']);
                    if ($pinned && $offline && $pinned->isExpired() && $pinned->expiry_date->toDateString() >= $soldOn) {
                        $taken = $this->takeSoldBeforeExpiry($dispense, $pinned, $want, $pharmacist);
                        $lastPrice = $pinned->sale_price_minor;
                        $total += $lastPrice * $taken;
                    } elseif ($pinned && $pinned->isExpired()) {
                        if (! $offline) {
                            throw new BusinessRuleException(__('dawai.errors.batch_expired', ['batch' => $pinned->batch_no]), 'items');
                        }
                        $price = $pinned->sale_price_minor;
                        $dispense->items()->create(['medicine_id' => $medicineId, 'batch_id' => null, 'quantity' => $want,
                            'unit_price_minor' => $price, 'line_total_minor' => $price * $want]);
                        $total += $price * $want;
                        StockConflict::query()->create(['pharmacy_id' => $pharmacyId, 'dispense_id' => $dispense->id,
                            'medicine_id' => $medicineId, 'batch_id' => $pinned->id, 'kind' => ConflictKind::ExpiredBatch,
                            'requested_qty' => $want, 'fulfilled_qty' => 0, 'note' => __('dawai.notes.expired_batch_line', ['batch' => $pinned->batch_no])]);
                        $conflict = true;

                        continue;
                    }
                }

                $batches = Batch::query()->where('pharmacy_id', $pharmacyId)->where('medicine_id', $medicineId)
                    ->fefo()->lockForUpdate()->get();
                $left = $want - $taken;
                foreach ($batches as $batch) {
                    if ($left === 0) {
                        break;
                    }
                    $take = min($left, $batch->available());
                    if ($take <= 0) {
                        continue;
                    }
                    $price = $batch->sale_price_minor;
                    $lastPrice = $price;
                    $item = $dispense->items()->create(['medicine_id' => $medicineId, 'batch_id' => $batch->id, 'quantity' => $take,
                        'unit_price_minor' => $price, 'line_total_minor' => $price * $take]);
                    $this->move->handle($batch, MovementType::Dispense, -$take, $pharmacist, null, $dispense);
                    $total += $item->line_total_minor;
                    $left -= $take;
                }

                if ($left > 0) {
                    if (! $offline) {
                        throw new BusinessRuleException(__('dawai.errors.insufficient', ['available' => $want - $left]), 'items');
                    }
                    $price = $lastPrice ?? $this->lastKnownPrice($pharmacyId, $medicineId) ?? $clientPrice ?? 0;
                    $dispense->items()->create(['medicine_id' => $medicineId, 'batch_id' => null, 'quantity' => $left,
                        'unit_price_minor' => $price, 'line_total_minor' => $price * $left]);
                    $total += $price * $left;
                    StockConflict::query()->create(['pharmacy_id' => $pharmacyId, 'dispense_id' => $dispense->id,
                        'medicine_id' => $medicineId, 'kind' => ConflictKind::Insufficient,
                        'requested_qty' => $want, 'fulfilled_qty' => $want - $left]);
                    $conflict = true;
                }
            }

            $dispense->update(['total_minor' => $total, 'has_conflict' => $conflict]);

            return $dispense;
        });
    }

    /**
     * The packs left the shelf while the batch was valid; the sale only arrived after the expiry date. What is still on
     * the batch is taken from it. What the nightly job already wrote off was not on the shelf any more: it is put back
     * and dispensed, so the ledger shows a sale instead of a loss. Returns the packs covered.
     */
    private function takeSoldBeforeExpiry(Dispense $dispense, Batch $batch, int $want, User $pharmacist): int
    {
        $batch = Batch::query()->lockForUpdate()->findOrFail($batch->id);
        $moved = fn (MovementType $type) => StockMovement::query()->where('batch_id', $batch->id)->where('type', $type->value);
        $writtenOff = -(int) $moved(MovementType::Expire)->sum('quantity')
            - (int) $moved(MovementType::Adjust)->where('source_type', $dispense->getMorphClass())->sum('quantity');

        $onShelf = min($want, $batch->available());
        $restore = min($want - $onShelf, max(0, $writtenOff));
        if ($restore > 0) {
            $this->move->handle($batch, MovementType::Adjust, $restore, $pharmacist, __('dawai.notes.sold_before_expiry'), $dispense);
        }
        $take = $onShelf + $restore;
        if ($take > 0) {
            $this->move->handle($batch, MovementType::Dispense, -$take, $pharmacist, null, $dispense);
            $dispense->items()->create(['medicine_id' => $batch->medicine_id, 'batch_id' => $batch->id, 'quantity' => $take,
                'unit_price_minor' => $batch->sale_price_minor, 'line_total_minor' => $batch->sale_price_minor * $take]);
        }

        return $take;
    }

    /**
     * Same medicine twice in one cart → one line (keeps FEFO allocation simple and correct).
     * Lines pinned to different batches stay separate so an expired pin is still detected.
     *
     * @param  list<array<string, mixed>>  $lines
     * @return list<array{medicine_id:int, quantity:int, batch_id:?int, unit_price_minor:?int}>
     */
    private function mergeLines(array $lines): array
    {
        $out = [];
        foreach ($lines as $l) {
            $key = $l['medicine_id'].':'.($l['batch_id'] ?? '');
            if (isset($out[$key])) {
                $out[$key]['quantity'] += (int) $l['quantity'];
            } else {
                $out[$key] = ['medicine_id' => (int) $l['medicine_id'], 'quantity' => (int) $l['quantity'],
                    'batch_id' => isset($l['batch_id']) ? (int) $l['batch_id'] : null,
                    'unit_price_minor' => isset($l['unit_price_minor']) ? (int) $l['unit_price_minor'] : null];
            }
        }

        return array_values($out);
    }

    private function lastKnownPrice(int $pharmacyId, int $medicineId): ?int
    {
        $price = Batch::withTrashed()->where('pharmacy_id', $pharmacyId)->where('medicine_id', $medicineId)
            ->latest('id')->value('sale_price_minor');

        return $price === null ? null : (int) $price;
    }

    private function nextNumber(int $pharmacyId): string
    {
        // Runs inside the transaction; the unique (pharmacy_id, number) index guards against a race.
        $seq = Dispense::withTrashed()->where('pharmacy_id', $pharmacyId)->lockForUpdate()->count() + 1;

        return sprintf('D%d-%06d', $pharmacyId, $seq);
    }
}
