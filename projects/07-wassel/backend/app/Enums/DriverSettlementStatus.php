<?php

namespace App\Enums;

use App\Enums\Concerns\HasLabel;
use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel as HasLabelContract;

enum DriverSettlementStatus: string implements HasColor, HasLabelContract
{
    use HasLabel;

    case Open = 'open';
    case Closed = 'closed';

    public static function translationKey(): string
    {
        return 'driver_settlement_status';
    }

    public function color(): string
    {
        return match ($this) {
            self::Open => 'warning',
            self::Closed => 'success',
        };
    }
}
