<?php

namespace App\Actions\Ledger;

use App\Enums\Currency;
use App\Enums\LedgerType;
use App\Models\Customer;
use App\Models\LedgerEntry;
use App\Models\User;

/** The single place ledger lines are written. Sign convention: + = the customer owes more. */
class AppendEntry
{
    /** @param array{sale_id?: int|null, reverses_id?: int|null, cash_session_id?: int|null, currency?: Currency|string, exchange_rate?: string, foreign_amount_minor?: int|null, note?: string|null, client_uuid?: string|null, occurred_at?: mixed} $extra */
    public function handle(Customer $customer, LedgerType $type, int $signedAmountMinor, ?User $by, array $extra = []): LedgerEntry
    {
        return LedgerEntry::query()->create([
            'shop_id' => $customer->shop_id,
            'customer_id' => $customer->id,
            'type' => $type,
            'amount_minor' => $signedAmountMinor,
            'user_id' => $by?->id,
            'sale_id' => $extra['sale_id'] ?? null,
            'reverses_id' => $extra['reverses_id'] ?? null,
            'cash_session_id' => $extra['cash_session_id'] ?? null,
            'currency' => $extra['currency'] ?? Currency::ILS,
            'exchange_rate' => $extra['exchange_rate'] ?? '1',
            'foreign_amount_minor' => $extra['foreign_amount_minor'] ?? null,
            'note' => $extra['note'] ?? null,
            'client_uuid' => $extra['client_uuid'] ?? null,
            'occurred_at' => $extra['occurred_at'] ?? now(),
        ]);
    }
}
