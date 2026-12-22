<?php

namespace App\Actions\Dispense;

use App\Exceptions\BusinessRuleException;
use App\Models\User;
use Illuminate\Support\Facades\Validator;

/**
 * POST pharmacy/dispenses/batch: each dispense is validated and recorded on its own (one bad one never blocks the rest).
 * Per-item result: {client_uuid, status: created|duplicate|rejected, id, number, has_conflict, conflicts, error, field}.
 */
class SyncDispensesBatch
{
    public function __construct(private RecordDispense $record) {}

    /**
     * @param  list<mixed>  $dispenses
     * @return list<array<string, mixed>>
     */
    public function handle(User $pharmacist, array $dispenses): array
    {
        $results = [];
        foreach ($dispenses as $payload) {
            $payload = is_array($payload) ? $payload : [];
            $uuid = $payload['client_uuid'] ?? null;
            $v = Validator::make($payload, DispenseRules::rules());
            if ($v->fails()) {
                $results[] = $this->rejected($uuid, $v->errors()->first(), $v->errors()->keys()[0] ?? null);

                continue;
            }
            try {
                ['dispense' => $d, 'duplicate' => $dup] = $this->record->handle($pharmacist, $v->validated());
                $results[] = [
                    'client_uuid' => $uuid, 'status' => $dup ? 'duplicate' : 'created', 'id' => $d->id, 'number' => $d->number,
                    'total_minor' => $d->total_minor, 'has_conflict' => $d->has_conflict,
                    'conflicts' => $d->conflicts->map(fn ($c) => ['medicine_id' => $c->medicine_id, 'kind' => $c->kind->value,
                        'requested_qty' => $c->requested_qty, 'fulfilled_qty' => $c->fulfilled_qty])->values()->all(),
                    'error' => null, 'field' => null,
                ];
            } catch (BusinessRuleException $e) {
                $results[] = $this->rejected($uuid, $e->getMessage(), $e->field);
            }
        }

        return $results;
    }

    /** @return array<string, mixed> */
    private function rejected(?string $uuid, string $error, ?string $field): array
    {
        return ['client_uuid' => $uuid, 'status' => 'rejected', 'id' => null, 'number' => null, 'total_minor' => null,
            'has_conflict' => false, 'conflicts' => [], 'error' => $error, 'field' => $field];
    }
}
