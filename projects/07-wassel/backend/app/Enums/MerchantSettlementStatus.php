<?php

namespace App\Enums;

use App\Enums\Concerns\HasLabel;
use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel as HasLabelContract;

enum MerchantSettlementStatus: string implements HasColor, HasLabelContract
{
    use HasLabel;

    case Pending = 'pending';
    case Paid = 'paid';

    public static function translationKey(): string
    {
        return 'merchant_settlement_status';
    }

    public function color(): string
    {
        return match ($this) {
            self::Pending => 'warning',
            self::Paid => 'success',
        };
    }
}
