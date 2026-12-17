<?php

namespace App\Enums;

use App\Enums\Concerns\HasLabel;
use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel as HasLabelContract;

enum Currency: string implements HasColor, HasLabelContract
{
    use HasLabel;

    case ILS = 'ILS';
    case USD = 'USD';
    case JOD = 'JOD';

    public static function translationKey(): string
    {
        return 'currency';
    }

    public function color(): string
    {
        return match ($this) {
            self::ILS => 'primary',
            self::USD => 'success',
            self::JOD => 'warning',
        };
    }

    /** Display symbol. */
    public function symbol(): string
    {
        return match ($this) {
            self::ILS => '₪',
            self::USD => '$',
            self::JOD => 'JD',
        };
    }

    /** Format integer minor units for display, e.g. 12500 → "125.00 ₪". */
    public function format(int $minor): string
    {
        return number_format($minor / 100, 2).' '.$this->symbol();
    }
}
