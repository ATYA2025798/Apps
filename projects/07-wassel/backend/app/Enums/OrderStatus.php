<?php

namespace App\Enums;

use App\Enums\Concerns\HasLabel;
use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasIcon;
use Filament\Support\Contracts\HasLabel as HasLabelContract;

enum OrderStatus: string implements HasColor, HasIcon, HasLabelContract
{
    use HasLabel;

    case New = 'new';
    case Assigned = 'assigned';
    case PickedUp = 'picked_up';
    case OnTheWay = 'on_the_way';
    case Delivered = 'delivered';
    case Failed = 'failed';
    case Returned = 'returned';

    public static function translationKey(): string
    {
        return 'order_status';
    }

    public function color(): string
    {
        return match ($this) {
            self::New => 'gray',
            self::Assigned => 'info',
            self::PickedUp => 'violet',
            self::OnTheWay => 'warning',
            self::Delivered => 'success',
            self::Failed => 'danger',
            self::Returned => 'orange',
        };
    }

    /** Brand hex (brand/tokens.json → color.status). */
    public function hex(): string
    {
        return match ($this) {
            self::New => '#64748B',
            self::Assigned => '#1D4ED8',
            self::PickedUp => '#7C3AED',
            self::OnTheWay => '#A16207',
            self::Delivered => '#15803D',
            self::Failed => '#B91C1C',
            self::Returned => '#9A3412',
        };
    }

    public function getIcon(): string
    {
        return match ($this) {
            self::New => 'heroicon-o-inbox',
            self::Assigned => 'heroicon-o-user',
            self::PickedUp => 'heroicon-o-archive-box',
            self::OnTheWay => 'heroicon-o-truck',
            self::Delivered => 'heroicon-o-check-circle',
            self::Failed => 'heroicon-o-exclamation-triangle',
            self::Returned => 'heroicon-o-arrow-uturn-left',
        };
    }

    /** The driver is carrying / about to carry it. */
    public function isActive(): bool
    {
        return in_array($this, [self::Assigned, self::PickedUp, self::OnTheWay], true);
    }

    /** Final for settlement purposes. */
    public function isFinal(): bool
    {
        return in_array($this, [self::Delivered, self::Returned], true);
    }

    /** Timestamp column set when the order enters this status. */
    public function timestampColumn(): ?string
    {
        return match ($this) {
            self::New => null,
            self::Assigned => 'assigned_at',
            self::PickedUp => 'picked_up_at',
            self::OnTheWay => 'on_the_way_at',
            self::Delivered => 'delivered_at',
            self::Failed => 'failed_at',
            self::Returned => 'returned_at',
        };
    }

    /** @return list<self> statuses a driver may move the order to from this one. */
    public function driverNext(): array
    {
        return match ($this) {
            self::Assigned => [self::PickedUp, self::Failed],
            self::PickedUp => [self::OnTheWay, self::Failed],
            self::OnTheWay => [self::Delivered, self::Failed],
            default => [],
        };
    }
}
