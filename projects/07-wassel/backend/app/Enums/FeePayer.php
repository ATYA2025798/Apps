<?php

namespace App\Enums;

use App\Enums\Concerns\HasLabel;
use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel as HasLabelContract;

enum FeePayer: string implements HasColor, HasLabelContract
{
    use HasLabel;

    case Customer = 'customer';
    case Merchant = 'merchant';

    public static function translationKey(): string
    {
        return 'fee_payer';
    }

    public function color(): string
    {
        return match ($this) {
            self::Customer => 'info',
            self::Merchant => 'warning',
        };
    }
}
