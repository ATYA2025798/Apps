<?php

namespace App\Enums;

use App\Enums\Concerns\HasLabel;
use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel as HasLabelContract;

enum LedgerType: string implements HasColor, HasLabelContract
{
    use HasLabel;

    case Debt = 'debt';
    case Payment = 'payment';
    case Adjustment = 'adjustment';

    public static function translationKey(): string
    {
        return 'ledger_type';
    }

    public function color(): string
    {
        return match ($this) {
            self::Debt => 'danger',
            self::Payment => 'success',
            self::Adjustment => 'gray',
        };
    }
}
