<?php

namespace App\Enums;

use App\Enums\Concerns\HasLabel;
use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel as HasLabelContract;

enum PaymentMethod: string implements HasColor, HasLabelContract
{
    use HasLabel;

    case Cash = 'cash';
    case Transfer = 'transfer';
    case Wallet = 'wallet';

    public static function translationKey(): string
    {
        return 'payment_method';
    }

    public function color(): string
    {
        return match ($this) {
            self::Cash => 'success',
            self::Transfer => 'info',
            self::Wallet => 'warning',
        };
    }
}
