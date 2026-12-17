<?php

namespace App\Enums;

use App\Enums\Concerns\HasLabel;
use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel as HasLabelContract;

enum MovementType: string implements HasColor, HasLabelContract
{
    use HasLabel;

    case In = 'in';
    case Out = 'out';

    public static function translationKey(): string
    {
        return 'movement_type';
    }

    public function color(): string
    {
        return match ($this) {
            self::In => 'success',
            self::Out => 'warning',
        };
    }
}
