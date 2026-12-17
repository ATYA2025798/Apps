<?php

namespace App\Enums;

use App\Enums\Concerns\HasLabel;
use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel as HasLabelContract;

enum ExceptionType: string implements HasColor, HasLabelContract
{
    use HasLabel;

    case DayOff = 'day_off';
    case Delay = 'delay';
    case CustomHours = 'custom_hours';

    public static function translationKey(): string
    {
        return 'exception_type';
    }

    public function color(): string
    {
        return match ($this) {
            self::DayOff => 'danger',
            self::Delay => 'warning',
            self::CustomHours => 'info',
        };
    }
}
