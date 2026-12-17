<?php

namespace App\Enums;

use App\Enums\Concerns\HasLabel;
use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel as HasLabelContract;

enum DenyReason: string implements HasColor, HasLabelContract
{
    use HasLabel;

    case UnknownCard = 'unknown_card';
    case InactiveMember = 'inactive_member';
    case NoSubscription = 'no_subscription';
    case NotStarted = 'not_started';
    case Expired = 'expired';
    case Frozen = 'frozen';
    case Cancelled = 'cancelled';
    case WrongSection = 'wrong_section';
    case OutsideHours = 'outside_hours';

    public static function translationKey(): string
    {
        return 'deny_reason';
    }

    public function color(): string
    {
        return match ($this) {
            self::UnknownCard => 'gray',
            self::InactiveMember => 'gray',
            self::NoSubscription => 'danger',
            self::NotStarted => 'warning',
            self::Expired => 'danger',
            self::Frozen => 'info',
            self::Cancelled => 'gray',
            self::WrongSection => 'warning',
            self::OutsideHours => 'warning',
        };
    }
}
