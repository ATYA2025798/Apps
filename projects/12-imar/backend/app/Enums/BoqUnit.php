<?php

namespace App\Enums;

use App\Enums\Concerns\HasLabel;
use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel as HasLabelContract;

enum BoqUnit: string implements HasColor, HasLabelContract
{
    use HasLabel;

    case M2 = 'm2';
    case M3 = 'm3';
    case Count = 'count';
    case LinearMetre = 'lm';

    public static function translationKey(): string
    {
        return 'boq_unit';
    }

    public function color(): string
    {
        return match ($this) {
            self::M2 => 'gray',
            self::M3 => 'gray',
            self::Count => 'gray',
            self::LinearMetre => 'gray',
        };
    }
}
