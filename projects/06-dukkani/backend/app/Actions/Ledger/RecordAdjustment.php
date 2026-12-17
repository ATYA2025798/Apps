<?php

namespace App\Actions\Ledger;

use App\Enums\LedgerType;
use App\Exceptions\BusinessRuleException;
use App\Models\Customer;
use App\Models\LedgerEntry;
use App\Models\User;

/** Owner-only correction (e.g. opening balance from the paper book, a forgiven amount). Note is mandatory. */
class RecordAdjustment
{
    public function __construct(private AppendEntry $append) {}

    public function handle(Customer $customer, User $by, int $signedAmountMinor, string $note): LedgerEntry
    {
        if ($signedAmountMinor === 0) {
            throw new BusinessRuleException(__('dukkani.errors.amount_nonzero'), 'amount_minor');
        }
        if (trim($note) === '') {
            throw new BusinessRuleException(__('dukkani.errors.note_required'), 'note');
        }

        return $this->append->handle($customer, LedgerType::Adjustment, $signedAmountMinor, $by, ['note' => $note]);
    }
}
