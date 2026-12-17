<?php

namespace App\Enums;

use App\Enums\Concerns\HasLabel;
use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel as HasLabelContract;

enum MovementSource: string implements HasColor, HasLabelContract
{
    use HasLabel;

    case Purchase = 'purchase';
    case Donation = 'donation';
    case BatchUsage = 'batch_usage';
    case Adjustment = 'adjustment';

    public static function translationKey(): string
    {
        return 'movement_source';
    }

    public function color(): string
    {
        return match ($this) {
            self::Purchase => 'info',
            self::Donation => 'success',
            self::BatchUsage => 'warning',
            self::Adjustment => 'gray',
        };
    }
}
