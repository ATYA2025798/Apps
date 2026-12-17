<?php

namespace App\Enums;

use App\Enums\Concerns\HasLabel;
use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel as HasLabelContract;

enum BookingStatus: string implements HasColor, HasLabelContract
{
    use HasLabel;

    case Booked = 'booked';
    case Cancelled = 'cancelled';
    case Attended = 'attended';
    case NoShow = 'no_show';

    public static function translationKey(): string
    {
        return 'booking_status';
    }

    public function color(): string
    {
        return match ($this) {
            self::Booked => 'primary',
            self::Cancelled => 'gray',
            self::Attended => 'success',
            self::NoShow => 'danger',
        };
    }
}
