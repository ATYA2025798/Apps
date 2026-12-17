<?php

namespace App\Enums;

use App\Enums\Concerns\HasLabel;
use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel as HasLabelContract;

enum PaymentMethod: string implements HasColor, HasLabelContract
{
    use HasLabel;

    case Cash = 'cash';
    case BankTransfer = 'bank_transfer';
    case Wallet = 'wallet';
    case Card = 'card';

    public static function translationKey(): string
    {
        return 'payment_method';
    }

    public function color(): string
    {
        return match ($this) {
            self::Cash => 'success',
            self::BankTransfer => 'info',
            self::Wallet => 'primary',
            self::Card => 'gray',
        };
    }
}
