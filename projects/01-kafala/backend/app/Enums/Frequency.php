<?php

namespace App\Enums;

use App\Enums\Concerns\HasLabel;
use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel as HasLabelContract;

enum Frequency: string implements HasColor, HasLabelContract
{
    use HasLabel;

    case Monthly = 'monthly';
    case Quarterly = 'quarterly';
    case Yearly = 'yearly';

    public static function translationKey(): string
    {
        return 'frequency';
    }

    public function months(): int
    {
        return match ($this) {
            self::Monthly => 1,
            self::Quarterly => 3,
            self::Yearly => 12,
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Monthly => 'primary',
            self::Quarterly => 'info',
            self::Yearly => 'success',
        };
    }
}
