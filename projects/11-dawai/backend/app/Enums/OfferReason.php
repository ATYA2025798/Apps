<?php

namespace App\Enums;

use App\Enums\Concerns\HasLabel;
use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel as HasLabelContract;

enum OfferReason: string implements HasColor, HasLabelContract
{
    use HasLabel;

    case NearExpiry = 'near_expiry';
    case Surplus = 'surplus';

    public static function translationKey(): string
    {
        return 'offer_reason';
    }

    public function color(): string
    {
        return match ($this) {
            self::NearExpiry => 'warning',
            self::Surplus => 'info',
        };
    }
}
