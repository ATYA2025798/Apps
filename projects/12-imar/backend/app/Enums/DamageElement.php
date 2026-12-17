<?php

namespace App\Enums;

use App\Enums\Concerns\HasLabel;
use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel as HasLabelContract;

enum DamageElement: string implements HasColor, HasLabelContract
{
    use HasLabel;

    case Structure = 'structure';
    case Walls = 'walls';
    case Roof = 'roof';
    case Openings = 'openings';
    case Plumbing = 'plumbing';
    case Electrical = 'electrical';
    case Finishes = 'finishes';

    public static function translationKey(): string
    {
        return 'damage_element';
    }

    public function color(): string
    {
        return match ($this) {
            self::Structure => 'gray',
            self::Walls => 'gray',
            self::Roof => 'gray',
            self::Openings => 'gray',
            self::Plumbing => 'gray',
            self::Electrical => 'gray',
            self::Finishes => 'gray',
        };
    }
}
