<?php

namespace App\Enums;

use App\Enums\Concerns\HasLabel;
use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel as HasLabelContract;

enum DuplicateStatus: string implements HasColor, HasLabelContract
{
    use HasLabel;

    case Open = 'open';
    case Merged = 'merged';
    case Dismissed = 'dismissed';

    public static function translationKey(): string
    {
        return 'duplicate_status';
    }

    public function color(): string
    {
        return match ($this) {
            self::Open => 'danger',
            self::Merged => 'success',
            self::Dismissed => 'gray',
        };
    }
}
