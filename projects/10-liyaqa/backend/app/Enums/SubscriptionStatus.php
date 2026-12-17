<?php

namespace App\Enums;

use App\Enums\Concerns\HasLabel;
use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel as HasLabelContract;

enum SubscriptionStatus: string implements HasColor, HasLabelContract
{
    use HasLabel;

    case Active = 'active';
    case Frozen = 'frozen';
    case Expired = 'expired';
    case Cancelled = 'cancelled';

    public static function translationKey(): string
    {
        return 'subscription_status';
    }

    public function color(): string
    {
        return match ($this) {
            self::Active => 'success',
            self::Frozen => 'info',
            self::Expired => 'warning',
            self::Cancelled => 'gray',
        };
    }
}
