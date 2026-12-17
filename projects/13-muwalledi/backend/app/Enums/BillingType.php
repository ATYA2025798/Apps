<?php

namespace App\Enums;

use App\Enums\Concerns\HasLabel;
use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel as HasLabelContract;

enum BillingType: string implements HasColor, HasLabelContract
{
    use HasLabel;

    case Metered = 'metered';
    case Ampere = 'ampere';
    case Flat = 'flat';

    public static function translationKey(): string
    {
        return 'billing_type';
    }

    public function color(): string
    {
        return match ($this) {
            self::Metered => 'primary',
            self::Ampere => 'info',
            self::Flat => 'gray',
        };
    }
}
