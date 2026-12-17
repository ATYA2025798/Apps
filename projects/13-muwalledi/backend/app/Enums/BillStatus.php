<?php

namespace App\Enums;

use App\Enums\Concerns\HasLabel;
use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel as HasLabelContract;

enum BillStatus: string implements HasColor, HasLabelContract
{
    use HasLabel;

    case Unpaid = 'unpaid';
    case Partial = 'partial';
    case Paid = 'paid';

    public static function translationKey(): string
    {
        return 'bill_status';
    }

    public function color(): string
    {
        return match ($this) {
            self::Unpaid => 'danger',
            self::Partial => 'warning',
            self::Paid => 'success',
        };
    }
}
