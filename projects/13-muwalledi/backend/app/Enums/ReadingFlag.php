<?php

namespace App\Enums;

use App\Enums\Concerns\HasLabel;
use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel as HasLabelContract;

enum ReadingFlag: string implements HasColor, HasLabelContract
{
    use HasLabel;

    case None = 'none';
    case AnomalyHigh = 'anomaly_high';
    case AnomalyZero = 'anomaly_zero';
    case Rollover = 'rollover';

    public static function translationKey(): string
    {
        return 'reading_flag';
    }

    public function color(): string
    {
        return match ($this) {
            self::None => 'success',
            self::AnomalyHigh => 'danger',
            self::AnomalyZero => 'warning',
            self::Rollover => 'info',
        };
    }
}
