<?php

namespace App\Enums;

use App\Enums\Concerns\HasLabel;
use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel as HasLabelContract;

/** The base currency (setting, ILS by default) holds every bill and ledger amount; the other is accepted for payments at a stored rate. */
enum Currency: string implements HasColor, HasLabelContract
{
    use HasLabel;

    case ILS = 'ILS';
    case USD = 'USD';

    public static function translationKey(): string
    {
        return 'currency';
    }

    public function minorUnit(): int
    {
        return 100;
    }

    public function symbol(): string
    {
        return match ($this) {
            self::USD => '$',
            self::ILS => '₪',
        };
    }

    public function format(int $minor): string
    {
        $sign = $minor < 0 ? '-' : '';

        return $sign.number_format(abs($minor) / 100, 2).' '.$this->symbol();
    }

    public function color(): string
    {
        return match ($this) {
            self::USD => 'success',
            self::ILS => 'primary',
        };
    }
}
