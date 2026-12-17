<?php

namespace App\Enums;

use App\Enums\Concerns\HasLabel;

enum ParentStatus: string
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
