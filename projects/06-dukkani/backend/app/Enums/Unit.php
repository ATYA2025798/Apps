<?php

namespace App\Enums;

use App\Enums\Concerns\HasLabel;
use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel as HasLabelContract;

enum Unit: string implements HasColor, HasLabelContract
{
    use HasLabel;

    case Piece = 'piece';
    case Kilo = 'kg';
    case Box = 'box';

    public static function translationKey(): string
    {
        return 'unit';
    }

    public function color(): string
    {
        return match ($this) {
            self::Piece => 'gray',
            self::Kilo => 'warning',
            self::Box => 'info',
        };
    }
}
