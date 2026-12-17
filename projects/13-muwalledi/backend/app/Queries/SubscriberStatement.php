<?php

namespace App\Queries;

use App\Models\LedgerEntry;
use App\Models\Subscriber;

/** Ledger lines with a running balance (oldest first). */
class SubscriberStatement
{
    /** @return array{subscriber: Subscriber, lines: list<array<string, mixed>>, balance:int} */
    public function build(Subscriber $subscriber, int $limit = 200): array
    {
        $entries = LedgerEntry::query()->where('subscriber_id', $subscriber->id)
            ->orderBy('occurred_at')->orderBy('id')->get();
        $running = 0;
        $lines = [];
        foreach ($entries as $e) {
            $running += $e->amount_minor;
            $lines[] = [
                'date' => $e->occurred_at,
                'type' => $e->type,
                'description' => $e->description,
                'debit' => $e->amount_minor > 0 ? $e->amount_minor : 0,
                'credit' => $e->amount_minor < 0 ? -$e->amount_minor : 0,
                'balance' => $running,
            ];
        }

        return [
            'subscriber' => $subscriber->loadMissing('line.powerSource'),
            'lines' => array_slice($lines, -$limit),
            'balance' => $running,
        ];
    }
}
