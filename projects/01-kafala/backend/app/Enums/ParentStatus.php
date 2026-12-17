<?php

namespace App\Enums;

use App\Enums\Concerns\HasLabel;
use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel as HasLabelContract;

enum ParentStatus: string implements HasColor, HasLabelContract
{
    use HasLabel;

    case Alive = 'alive';
    case Deceased = 'deceased';
    case Unknown = 'unknown';

    public static function translationKey(): string
    {
        return 'parent_status';
    }

    public function color(): string
    {
        return match ($this) {
            self::Alive => 'success',
            self::Deceased => 'gray',
            self::Unknown => 'warning',
        };
    }
}
