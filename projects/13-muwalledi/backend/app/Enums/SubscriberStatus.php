<?php

namespace App\Enums;

use App\Enums\Concerns\HasLabel;
use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel as HasLabelContract;

enum SubscriberStatus: string implements HasColor, HasLabelContract
{
    use HasLabel;

    case Active = 'active';
    case Suspended = 'suspended';
    case Disconnected = 'disconnected';
    case Closed = 'closed';

    public static function translationKey(): string
    {
        return 'subscriber_status';
    }

    public function color(): string
    {
        return match ($this) {
            self::Active => 'success',
            self::Suspended => 'warning',
            self::Disconnected => 'danger',
            self::Closed => 'gray',
        };
    }
}
