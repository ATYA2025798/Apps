<?php

namespace App\Enums;

use App\Enums\Concerns\HasLabel;
use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel as HasLabelContract;

enum ResponseStatus: string implements HasColor, HasLabelContract
{
    use HasLabel;

    case Accepted = 'accepted';
    case Arrived = 'arrived';
    case Donated = 'donated';
    case NoShow = 'no_show';
    case Declined = 'declined';

    public static function translationKey(): string
    {
        return 'response_status';
    }

    public function color(): string
    {
        return match ($this) {
            self::Accepted => 'info',
            self::Arrived => 'warning',
            self::Donated => 'success',
            self::NoShow => 'danger',
            self::Declined => 'gray',
        };
    }

    /** Donor is on the way / at the hospital and has not donated yet. */
    public function isPending(): bool
    {
        return $this === self::Accepted || $this === self::Arrived;
    }

    /** Final states can no longer be changed by the donor. */
    public function isFinal(): bool
    {
        return in_array($this, [self::Arrived, self::Donated, self::NoShow], true);
    }
}
