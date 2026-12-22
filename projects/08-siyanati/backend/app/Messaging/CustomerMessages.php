<?php

namespace App\Messaging;

use App\Enums\TicketStatus;
use App\Models\Ticket;
use App\Support\Money;

/** Ready-made Arabic WhatsApp texts with the tracking link (spec §3). */
class CustomerMessages
{
    public function __construct(private readonly MessagingChannel $channel) {}

    public function text(Ticket $ticket): ?string
    {
        $ticket->loadMissing(['customer', 'device', 'latestQuote']);
        $shop = config('siyanati.shop.name');
        $device = $ticket->device->title();
        $link = $ticket->trackingUrl();

        return match ($ticket->status) {
            TicketStatus::WaitingApproval => __('siyanati.wa.waiting_approval', [
                'name' => $ticket->customer->name, 'device' => $device, 'number' => $ticket->number,
                'total' => Money::format($ticket->latestQuote?->total, $ticket->currency), 'link' => $link, 'shop' => $shop,
            ], 'ar'),
            TicketStatus::Ready => __('siyanati.wa.ready', [
                'name' => $ticket->customer->name, 'device' => $device, 'number' => $ticket->number,
                'link' => $link, 'shop' => $shop, 'hours' => config('siyanati.shop.hours'),
            ], 'ar'),
            TicketStatus::RejectedByCustomer, TicketStatus::CannotRepair => __('siyanati.wa.returned', [
                'name' => $ticket->customer->name, 'device' => $device, 'number' => $ticket->number,
                'link' => $link, 'shop' => $shop, 'hours' => config('siyanati.shop.hours'),
            ], 'ar'),
            default => __('siyanati.wa.status', [
                'name' => $ticket->customer->name, 'device' => $device, 'number' => $ticket->number,
                'status' => $ticket->status->label('ar'), 'link' => $link, 'shop' => $shop,
            ], 'ar'),
        };
    }

    /** wa.me link for the current status, or null when the status does not call for a message. */
    public function linkFor(Ticket $ticket, bool $any = false): ?string
    {
        if (! $any && ! $ticket->status->notifiesCustomer()) {
            return null;
        }

        return $this->channel->send($ticket->customer->phone, (string) $this->text($ticket));
    }
}
