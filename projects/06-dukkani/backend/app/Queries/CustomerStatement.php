<?php

namespace App\Queries;

use App\Models\Customer;
use App\Models\LedgerEntry;

/** Ledger lines of one customer with a running balance (oldest first). */
final class CustomerStatement
{
    /** @return array{balance_minor: int, entries: list<array<string, mixed>>} */
    public function for(Customer $customer, ?int $limit = null): array
    {
        $running = 0;
        $rows = [];
        LedgerEntry::query()->where('customer_id', $customer->id)->with('sale:id,number')
            ->orderBy('occurred_at')->orderBy('id')->get()
            ->each(function (LedgerEntry $e) use (&$running, &$rows) {
                $running += $e->amount_minor;
                $rows[] = [
                    'id' => $e->id,
                    'type' => $e->type->value,
                    'type_label' => $e->type->label(),
                    'amount_minor' => $e->amount_minor,
                    'balance_after_minor' => $running,
                    'sale_id' => $e->sale_id,
                    'sale_number' => $e->sale?->number,
                    'reverses_id' => $e->reverses_id,
                    'currency' => $e->currency->value,
                    'foreign_amount_minor' => $e->foreign_amount_minor,
                    'exchange_rate' => (string) $e->exchange_rate,
                    'note' => $e->note,
                    'occurred_at' => $e->occurred_at->toIso8601String(),
                ];
            });
        if ($limit !== null) {
            $rows = array_slice($rows, -$limit);
        }

        return ['balance_minor' => $running, 'entries' => array_values(array_reverse($rows))];
    }
}
