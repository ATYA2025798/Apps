<?php

namespace App\Enums;

use App\Enums\Concerns\HasLabel;
use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel as HasLabelContract;

enum AppointmentStatus: string implements HasColor, HasLabelContract
{
    use HasLabel;

    case Booked = 'booked';
    case CheckedIn = 'checked_in';
    case InProgress = 'in_progress';
    case Done = 'done';
    case NoShow = 'no_show';
    case Cancelled = 'cancelled';

    public static function translationKey(): string
    {
        return 'appointment_status';
    }

    public function color(): string
    {
        return match ($this) {
            self::Booked => 'info',
            self::CheckedIn => 'warning',
            self::InProgress => 'primary',
            self::Done => 'success',
            self::NoShow => 'danger',
            self::Cancelled => 'gray',
        };
    }

    /** Statuses that still hold the slot / count as "active". */
    public static function active(): array
    {
        return [self::Booked, self::CheckedIn, self::InProgress];
    }
}
