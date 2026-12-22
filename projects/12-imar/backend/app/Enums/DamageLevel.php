<?php

namespace App\Enums;

use App\Enums\Concerns\HasLabel;
use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel as HasLabelContract;

enum DamageLevel: string implements HasColor, HasLabelContract
{
    use HasLabel;

    case Total = 'total';
    case Severe = 'severe';
    case Partial = 'partial';
    case Minor = 'minor';
    case None = 'none';

    public static function translationKey(): string
    {
        return 'damage_level';
    }

    public function color(): string
    {
        return match ($this) {
            self::Total => 'rose',
            self::Severe => 'orange',
            self::Partial => 'warning',
            self::Minor => 'lime',
            self::None => 'success',
        };
    }

    /** Brand hex (brand/tokens.json → color.damage). */
    public function hex(): string
    {
        return match ($this) {
            self::Total => '#7F1D1D',
            self::Severe => '#C2410C',
            self::Partial => '#A16207',
            self::Minor => '#4D7C0F',
            self::None => '#15803D',
        };
    }

    /** total → the unit is rebuilt (rebuild template by floor area) instead of itemised repairs. */
    public function needsRebuild(): bool
    {
        return $this === self::Total;
    }
}
