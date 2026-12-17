<?php

namespace App\Enums;

use App\Enums\Concerns\HasLabel;
use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel as HasLabelContract;

enum DriverStatus: string implements HasColor, HasLabelContract
{
    use HasLabel;

    case Offline = 'offline';
    case Available = 'available';
    case Busy = 'busy';

    public static function translationKey(): string
    {
        return 'driver_status';
    }

    public function color(): string
    {
        return match ($this) {
            self::Offline => 'gray',
            self::Available => 'success',
            self::Busy => 'warning',
        };
    }
}
