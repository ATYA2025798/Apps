<?php

namespace App\Actions\Ledger;

use App\Enums\LedgerType;
use App\Exceptions\BusinessRuleException;
use App\Models\LedgerEntry;
use App\Models\Subscriber;
use App\Models\User;

/** Admin correction: + adds debt, − forgives / credits. A reason is mandatory (audit trail). */
class RecordAdjustment
{
    public function __construct(private PostEntry $ledger) {}

    public function handle(Subscriber $subscriber, int $amountMinor, string $reason, User $by): LedgerEntry
    {
        if (! $by->isAdmin()) {
            throw new BusinessRuleException(__('muwalledi.errors.admin_only'));
        }
        if ($amountMinor === 0 || trim($reason) === '') {
            throw new BusinessRuleException(__('muwalledi.errors.adjustment_invalid'), 'amount_minor');
        }

        return $this->ledger->handle($subscriber, LedgerType::Adjustment, $amountMinor, null, $reason, $by->id);
    }
}
