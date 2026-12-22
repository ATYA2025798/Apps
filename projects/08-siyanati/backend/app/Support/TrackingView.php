<?php

namespace App\Support;

use App\Enums\QuoteStatus;
use App\Models\Ticket;
use App\Models\TicketEvent;

/**
 * What the customer may see on /s/{token}: status, public timeline, the quote, invoice summary and warranty.
 * Deliberately excludes internal notes, technician names, lock data, photos and the customer's phone.
 */
final class TrackingView
{
    /** @return array<string, mixed> */
    public static function for(Ticket $ticket): array
    {
        $ticket->loadMissing(['device', 'events', 'latestQuote', 'invoice', 'warranty', 'warrantyClaim']);
        $quote = $ticket->latestQuote;
        $w = $ticket->warranty;

        return [
            'number' => $ticket->number,
            'device' => $ticket->device->title(),
            'device_type' => $ticket->device->type->label(),
            'status' => ['value' => $ticket->status->value, 'label' => $ticket->status->label(), 'color' => $ticket->status->hex(), 'step' => $ticket->status->step()],
            'received_at' => $ticket->created_at?->toIso8601String(),
            'due_at' => $ticket->status->isOpen() && ! $ticket->status->awaitsPickup() ? $ticket->due_at?->toIso8601String() : null,
            'late' => $ticket->isOverdue(),
            'collect_unrepaired' => $ticket->status->goesBackUnrepaired(),
            'under_warranty' => $ticket->warranty_claim_of !== null,
            'timeline' => $ticket->events->where('is_public', true)->map(fn (TicketEvent $e) => [
                'status' => $e->status->value, 'label' => $e->status->label(), 'note' => $e->note, 'at' => $e->created_at?->toIso8601String(),
            ])->values()->all(),
            'quote' => $quote && $quote->decided_via !== 'superseded' ? [
                'id' => $quote->id, 'status' => $quote->status->value, 'items' => array_map(fn ($i) => [
                    'description' => $i['description'], 'qty' => $i['qty'], 'unit_price' => $i['unit_price'],
                ], $quote->items), 'total' => $quote->total, 'currency' => $quote->currency, 'note' => $quote->note,
                'pending' => $quote->status === QuoteStatus::Sent,
                'decided_at' => $quote->decided_at?->toIso8601String(),
            ] : null,
            'invoice' => $ticket->invoice ? [
                'total' => $ticket->invoice->total, 'deposit' => $ticket->invoice->deposit, 'remaining' => $ticket->invoice->remaining,
                'paid' => $ticket->invoice->isPaid(), 'currency' => $ticket->invoice->currency,
            ] : null,
            'deposit' => $ticket->deposit,
            'warranty' => $w ? ['days' => $w->days, 'covers' => $w->covers, 'ends_at' => $w->ends_at->toIso8601String(), 'active' => $w->isActive()] : null,
            'shop' => config('siyanati.shop'),
        ];
    }
}
