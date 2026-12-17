<?php

namespace App\Actions\Ledger;

use App\Enums\LedgerType;
use App\Models\LedgerEntry;
use App\Models\Subscriber;
use Illuminate\Database\Eloquent\Model;

/** The only way to write the ledger. Balance = Σ entries (+ owed, − paid). */
class PostEntry
{
    public function handle(Subscriber $subscriber, LedgerType $type, int $amountMinor, ?Model $reference = null, ?string $description = null, ?int $by = null, $at = null): LedgerEntry
    {
        return LedgerEntry::query()->create([
            'subscriber_id' => $subscriber->id,
            'type' => $type,
            'amount_minor' => $amountMinor,
            'reference_type' => $reference?->getMorphClass(),
            'reference_id' => $reference?->getKey(),
            'description' => $description,
            'created_by' => $by ?? auth()->id(),
            'occurred_at' => $at ?? now(),
        ]);
    }
}
