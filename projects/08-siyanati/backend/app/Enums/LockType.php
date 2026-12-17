<?php

namespace App\Enums;

use App\Enums\Concerns\HasLabel;
use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel as HasLabelContract;

enum LockType: string implements HasColor, HasLabelContract
{
    use HasLabel;

    case None = 'none';
    case Pin = 'pin';
    case Password = 'password';
    case Pattern = 'pattern';

    public static function translationKey(): string
    {
        return 'lock_type';
    }

    public function color(): string
    {
        return match ($this) {
            self::None => 'gray',
            default => 'warning',
        };
    }
}
