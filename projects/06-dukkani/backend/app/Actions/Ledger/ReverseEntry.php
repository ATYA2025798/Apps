<?php

namespace App\Actions\Ledger;

use App\Exceptions\BusinessRuleException;
use App\Models\CashSession;
use App\Models\LedgerEntry;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/** Nothing is deleted: a wrong entry is cancelled by an equal and opposite entry pointing at it. */
class ReverseEntry
{
    public function __construct(private AppendEntry $append) {}

    public function handle(LedgerEntry $entry, User $by, string $reason): LedgerEntry
    {
        if ($entry->reverses_id !== null) {
            throw new BusinessRuleException(__('dukkani.errors.cannot_reverse_reversal'), 'entry');
        }
        if (trim($reason) === '') {
            throw new BusinessRuleException(__('dukkani.errors.note_required'), 'note');
        }

        return DB::transaction(function () use ($entry, $by, $reason) {
            if (LedgerEntry::query()->where('reverses_id', $entry->id)->lockForUpdate()->exists()) {
                throw new BusinessRuleException(__('dukkani.errors.already_reversed'), 'entry');
            }

            return $this->append->handle($entry->customer, $entry->type, -$entry->amount_minor, $by, [
                'reverses_id' => $entry->id,
                'sale_id' => $entry->sale_id,
                // the wrong payment is still counted in the drawer that took it: take it out while that drawer is open
                'cash_session_id' => CashSession::query()->open()->whereKey($entry->cash_session_id)->value('id'),
                'currency' => $entry->currency,
                'exchange_rate' => (string) $entry->exchange_rate,
                'foreign_amount_minor' => $entry->foreign_amount_minor,
                'note' => $reason,
            ]);
        });
    }
}
