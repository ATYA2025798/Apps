<?php

namespace App\Enums;

use App\Enums\Concerns\HasLabel;
use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel as HasLabelContract;

enum Availability: string implements HasColor, HasLabelContract
{
    use HasLabel;

    case Available = 'available';
    case Limited = 'limited';
    case None = 'none';

    public static function translationKey(): string
    {
        return 'availability';
    }

    public function color(): string
    {
        return match ($this) {
            self::Available => 'success',
            self::Limited => 'primary',
            self::None => 'gray',
        };
    }

    /** Public indicator only — never the number: ≥ 5 packs = available, 1–4 = limited. */
    public static function fromQuantity(int $qty): self
    {
        return match (true) {
            $qty >= 5 => self::Available,
            $qty >= 1 => self::Limited,
            default => self::None,
        };
    }
}
