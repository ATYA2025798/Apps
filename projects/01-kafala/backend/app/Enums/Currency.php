<?php

namespace App\Enums;

use App\Enums\Concerns\HasLabel;
use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel as HasLabelContract;

enum Currency: string implements HasColor, HasLabelContract
{
    use HasLabel;

    case USD = 'USD';
    case ILS = 'ILS';
    case JOD = 'JOD';

    public static function translationKey(): string
    {
        return 'currency';
    }

    /** Number of minor units in one major unit (JOD uses fils = 1/1000). */
    public function minorUnit(): int
    {
        return $this === self::JOD ? 1000 : 100;
    }

    public function symbol(): string
    {
        return match ($this) {
            self::USD => '$',
            self::ILS => '₪',
            self::JOD => 'د.أ',
        };
    }

    public function format(int $minor): string
    {
        $decimals = $this === self::JOD ? 3 : 2;

        return number_format($minor / $this->minorUnit(), $decimals).' '.$this->value;
    }

    public function color(): string
    {
        return match ($this) {
            self::USD => 'success',
            self::ILS => 'primary',
            self::JOD => 'info',
        };
    }
}
