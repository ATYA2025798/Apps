<?php

namespace App\Enums;

use App\Enums\Concerns\HasLabel;
use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel as HasLabelContract;

enum BuildingType: string implements HasColor, HasLabelContract
{
    use HasLabel;

    case Residential = 'residential';
    case Mixed = 'mixed';

    public static function translationKey(): string
    {
        return 'building_type';
    }

    public function color(): string
    {
        return match ($this) {
            self::Residential => 'gray',
            self::Mixed => 'info',
        };
    }
}
