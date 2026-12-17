<?php

namespace App\Enums;

use App\Enums\Concerns\HasLabel;
use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel as HasLabelContract;

enum PeriodType: string implements HasColor, HasLabelContract
{
    use HasLabel;

    case Weekly = 'weekly';
    case Monthly = 'monthly';

    public static function translationKey(): string
    {
        return 'period_type';
    }

    public function color(): string
    {
        return match ($this) {
            self::Weekly => 'primary',
            self::Monthly => 'info',
        };
    }
}
