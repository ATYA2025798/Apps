<?php

namespace App\Enums;

use App\Enums\Concerns\HasLabel;
use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel as HasLabelContract;

/** ILS is the shop's base currency (prices, debts). USD is accepted as a payment currency at the day's rate. */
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
