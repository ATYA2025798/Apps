<?php

namespace App\Enums;

use App\Enums\Concerns\HasLabel;

enum PaymentMethod: string
{
    use HasLabel;

    case Cash = 'cash';
    case BankTransfer = 'bank_transfer';
    case MoneyTransfer = 'money_transfer';
    case Online = 'online';
    case Other = 'other';

    public static function translationKey(): string
    {
        return 'payment_method';
    }

    public function color(): string
    {
        return match ($this) {
            self::Cash => 'gray',
            self::BankTransfer => 'primary',
            self::MoneyTransfer => 'info',
            self::Online => 'success',
            self::Other => 'gray',
        };
    }
}
