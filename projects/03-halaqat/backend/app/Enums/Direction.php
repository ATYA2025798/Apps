<?php

namespace App\Enums;

use App\Enums\Concerns\HasLabel;
use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel as HasLabelContract;

enum Direction: string implements HasColor, HasLabelContract
{
    use HasLabel;

    case FromNas = 'from_nas';
    case FromBaqarah = 'from_baqarah';

    public static function translationKey(): string
    {
        return 'direction';
    }

    public function color(): string
    {
        return match ($this) {
            self::FromNas => 'primary',
            self::FromBaqarah => 'info',
        };
    }
}
