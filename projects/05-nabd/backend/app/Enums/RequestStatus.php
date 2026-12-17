<?php

namespace App\Enums;

use App\Enums\Concerns\HasLabel;
use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel as HasLabelContract;

enum RequestStatus: string implements HasColor, HasLabelContract
{
    use HasLabel;

    case Open = 'open';
    case Fulfilled = 'fulfilled';
    case Expired = 'expired';
    case Cancelled = 'cancelled';

    public static function translationKey(): string
    {
        return 'request_status';
    }

    public function color(): string
    {
        return match ($this) {
            self::Open => 'primary',
            self::Fulfilled => 'success',
            self::Expired => 'gray',
            self::Cancelled => 'danger',
        };
    }
}
