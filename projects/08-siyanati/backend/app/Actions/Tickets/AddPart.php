<?php

namespace App\Actions\Tickets;

use App\Exceptions\BusinessRuleException;
use App\Models\Part;
use App\Models\Ticket;
use App\Models\TicketPart;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Use a spare part on a ticket: decrements stock (never below zero), snapshots sell/cost price.
 * Idempotent by client_uuid (the app may resend after a timeout) — the repeat returns the existing row.
 */
class AddPart
{
    /** @return array{line: TicketPart, created: bool} */
    public function handle(Ticket $ticket, int $partId, int $quantity, ?User $by, ?string $clientUuid = null): array
    {
        if ($clientUuid && ($existing = TicketPart::query()->where('client_uuid', $clientUuid)->first())) {
            if ($existing->ticket_id !== $ticket->id) {
                throw new BusinessRuleException(__('siyanati.errors.uuid_conflict'), 'client_uuid');
            }

            return ['line' => $existing, 'created' => false];
        }
        if (! $ticket->status->isOpen()) {
            throw new BusinessRuleException(__('siyanati.errors.ticket_closed'), 'status');
        }
        if ($ticket->invoice?->paid_at) {
            throw new BusinessRuleException(__('siyanati.errors.invoice_locked'), 'status');
        }
        if ($quantity < 1 || $quantity > 20) {
            throw new BusinessRuleException(__('validation.between.numeric', ['attribute' => 'quantity', 'min' => 1, 'max' => 20]), 'quantity');
        }

        return DB::transaction(function () use ($ticket, $partId, $quantity, $by, $clientUuid) {
            /** @var Part $part */
            $part = Part::query()->lockForUpdate()->findOrFail($partId);
            if ($part->quantity < $quantity) {
                throw new BusinessRuleException(__('siyanati.errors.out_of_stock', ['part' => $part->name, 'left' => $part->quantity]), 'part_id');
            }
            $part->decrement('quantity', $quantity);
            $line = $ticket->parts()->create([
                'part_id' => $part->id, 'quantity' => $quantity, 'unit_price' => $part->sell_price,
                'unit_cost' => $part->cost_price, 'added_by' => $by?->id, 'client_uuid' => $clientUuid,
            ]);
            $ticket->touch();

            return ['line' => $line, 'created' => true];
        });
    }

    /** Remove a line (wrong part) and put the stock back. */
    public function remove(TicketPart $line): void
    {
        $ticket = $line->ticket;
        if (! $ticket->status->isOpen() || $ticket->invoice?->paid_at) {
            throw new BusinessRuleException(__('siyanati.errors.invoice_locked'), 'status');
        }
        DB::transaction(function () use ($line, $ticket) {
            Part::withTrashed()->whereKey($line->part_id)->increment('quantity', $line->quantity);
            $line->delete();
            $ticket->touch();
        });
    }
}
