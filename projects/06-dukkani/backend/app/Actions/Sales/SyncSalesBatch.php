<?php

namespace App\Actions\Sales;

use App\Exceptions\BusinessRuleException;
use App\Models\User;
use Illuminate\Support\Facades\Validator;

/**
 * POST sales/batch: each sale is validated and recorded on its own (one bad receipt never blocks the rest).
 * Per-item result: {client_uuid, status: created|duplicate|rejected, id, number, needs_review, error}.
 */
class SyncSalesBatch
{
    public function __construct(private RecordSale $record) {}

    /**
     * @param  list<array<string, mixed>>  $sales
     * @return list<array<string, mixed>>
     */
    public function handle(User $cashier, array $sales): array
    {
        $results = [];
        foreach ($sales as $payload) {
            $uuid = is_array($payload) ? ($payload['client_uuid'] ?? null) : null;
            $v = Validator::make(is_array($payload) ? $payload : [], SaleRules::rules());
            if ($v->fails()) {
                $results[] = ['client_uuid' => $uuid, 'status' => 'rejected', 'id' => null, 'number' => null,
                    'needs_review' => false, 'error' => $v->errors()->first(), 'field' => $v->errors()->keys()[0] ?? null];

                continue;
            }
            try {
                ['sale' => $sale, 'duplicate' => $dup] = $this->record->handle($cashier, $v->validated() + ['owner_pin' => $payload['owner_pin'] ?? null]);
                $results[] = ['client_uuid' => $uuid, 'status' => $dup ? 'duplicate' : 'created', 'id' => $sale->id,
                    'number' => $sale->number, 'needs_review' => $sale->reviewed_at === null && $sale->limit_override->value === 'unverified',
                    'error' => null, 'field' => null];
            } catch (BusinessRuleException $e) {
                $results[] = ['client_uuid' => $uuid, 'status' => 'rejected', 'id' => null, 'number' => null,
                    'needs_review' => false, 'error' => $e->getMessage(), 'field' => $e->field];
            }
        }

        return $results;
    }
}
