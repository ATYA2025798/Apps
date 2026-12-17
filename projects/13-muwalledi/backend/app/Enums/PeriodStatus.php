<?php

namespace App\Enums;

use App\Enums\Concerns\HasLabel;
use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel as HasLabelContract;

enum PeriodStatus: string implements HasColor, HasLabelContract
{
    use HasLabel;

    case Open = 'open';
    case Issued = 'issued';
    case Closed = 'closed';

    public static function translationKey(): string
    {
        return 'period_status';
    }

    public function color(): string
    {
        return match ($this) {
            self::Open => 'warning',
            self::Issued => 'success',
            self::Closed => 'gray',
        };
    }
}
