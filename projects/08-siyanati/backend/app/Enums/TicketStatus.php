<?php

namespace App\Enums;

use App\Enums\Concerns\HasLabel;
use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel as HasLabelContract;

/**
 * Repair ticket lifecycle (spec §2). The allowed moves live here so the dashboard, the API,
 * the Kanban board and the tests share one state machine.
 *
 * received → diagnosing → waiting_approval → approved → (waiting_parts ⇄) repairing → testing → ready → delivered
 * side exits: rejected_by_customer (quote rejected), cannot_repair — both end with the device handed back (delivered).
 * ways back while the device is still in the shop: rejected / cannot repair / repairing → diagnosing (a new quote is needed:
 * lower price, second fault, pressed by mistake) and ready → repairing (the customer tried it at the counter: not fixed).
 */
enum TicketStatus: string implements HasColor, HasLabelContract
{
    use HasLabel;

    case Received = 'received';
    case Diagnosing = 'diagnosing';
    case WaitingApproval = 'waiting_approval';
    case Approved = 'approved';
    case WaitingParts = 'waiting_parts';
    case Repairing = 'repairing';
    case Testing = 'testing';
    case Ready = 'ready';
    case Delivered = 'delivered';
    case RejectedByCustomer = 'rejected_by_customer';
    case CannotRepair = 'cannot_repair';

    public static function translationKey(): string
    {
        return 'ticket_status';
    }

    /** @return list<self> */
    public function next(): array
    {
        return match ($this) {
            self::Received => [self::Diagnosing, self::CannotRepair],
            self::Diagnosing => [self::WaitingApproval, self::CannotRepair],
            self::WaitingApproval => [self::Approved, self::RejectedByCustomer],
            self::Approved => [self::WaitingParts, self::Repairing],
            self::WaitingParts => [self::Repairing, self::CannotRepair],
            self::Repairing => [self::Testing, self::WaitingParts, self::Diagnosing, self::CannotRepair],
            self::Testing => [self::Ready, self::Repairing],
            self::Ready => [self::Delivered, self::Repairing],
            self::RejectedByCustomer, self::CannotRepair => [self::Delivered, self::Diagnosing],
            self::Delivered => [],
        };
    }

    public function canMoveTo(self $to): bool
    {
        return in_array($to, $this->next(), true);
    }

    /** Moves a technician may make himself. Approval/rejection come from the customer (or staff on his behalf); hand-over is front desk. */
    public function technicianMayMoveTo(self $to): bool
    {
        return $this->canMoveTo($to) && ! in_array($to, [self::Approved, self::RejectedByCustomer, self::Delivered], true);
    }

    /** Device still in the shop. */
    public function isOpen(): bool
    {
        return $this !== self::Delivered;
    }

    /** Statuses after which a WhatsApp message with the tracking link is offered (spec §3). */
    public function notifiesCustomer(): bool
    {
        return $this === self::WaitingApproval || $this->awaitsPickup();
    }

    /** The work is over and the device only waits for its owner: never "late", and the customer must be told to come. */
    public function awaitsPickup(): bool
    {
        return $this === self::Ready || $this->goesBackUnrepaired();
    }

    public function goesBackUnrepaired(): bool
    {
        return in_array($this, [self::RejectedByCustomer, self::CannotRepair], true);
    }

    /** @return list<string> */
    public static function pickupValues(): array
    {
        return [self::Ready->value, self::RejectedByCustomer->value, self::CannotRepair->value];
    }

    /** @return list<self> */
    public static function open(): array
    {
        return array_values(array_filter(self::cases(), fn (self $s) => $s->isOpen()));
    }

    /** Progress shown on the public tracking page (1..6). */
    public function step(): int
    {
        return match ($this) {
            self::Received => 1,
            self::Diagnosing => 2,
            self::WaitingApproval, self::RejectedByCustomer => 3,
            self::Approved, self::WaitingParts, self::Repairing => 4,
            self::Testing, self::CannotRepair => 5,
            self::Ready, self::Delivered => 6,
        };
    }

    /** The customer reads "waiting for your approval"; the staff reads who it waits for. */
    public function forStaff(): string
    {
        return $this === self::WaitingApproval ? __('admin.bench.waiting') : $this->label();
    }

    public function color(): string
    {
        return match ($this) {
            self::Received => 'gray',
            self::Diagnosing => 'info',
            self::WaitingApproval, self::WaitingParts => 'warning',
            self::Approved, self::Repairing, self::Testing => 'primary',
            self::Ready, self::Delivered => 'success',
            self::RejectedByCustomer, self::CannotRepair => 'danger',
        };
    }

    /** Hex from brand/tokens.json (color.ticket.*), used on the public page, the receipt and the app. */
    public function hex(): string
    {
        return match ($this) {
            self::Received => '#64748B',
            self::Diagnosing => '#6D28D9',
            self::WaitingApproval => '#B45309',
            self::Approved => '#0E7490',
            self::WaitingParts => '#A16207',
            self::Repairing => '#334155',
            self::Testing => '#1D4ED8',
            self::Ready => '#15803D',
            self::Delivered => '#166534',
            self::RejectedByCustomer => '#B91C1C',
            self::CannotRepair => '#9F1239',
        };
    }
}
