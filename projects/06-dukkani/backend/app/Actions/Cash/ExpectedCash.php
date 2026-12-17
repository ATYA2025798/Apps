<?php

namespace App\Actions\Cash;

use App\Enums\LedgerType;
use App\Models\CashSession;

/** What should be in the drawer: opening float + cash taken on sales + cash debt payments, all in ILS. */
class ExpectedCash
{
    public function handle(CashSession $session): int
    {
        $sales = (int) $session->sales()->sum('paid_cash_minor');
        $payments = -(int) $session->ledgerEntries()->where('type', LedgerType::Payment->value)->sum('amount_minor');

        return $session->opening_minor + $sales + $payments;
    }
}
