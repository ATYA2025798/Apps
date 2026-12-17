<?php

namespace App\Enums;

use App\Enums\Concerns\HasLabel;

enum OrphanStatus: string
{
    use HasLabel;

    case Waiting = 'waiting';
    case Sponsored = 'sponsored';
    case Suspended = 'suspended';
    case Graduated = 'graduated';

    public static function translationKey(): string
    {
        return 'orphan_status';
    }

    public function color(): string
    {
        return match ($this) {
            self::Waiting => 'warning',
            self::Sponsored => 'success',
            self::Suspended => 'danger',
            self::Graduated => 'gray',
        };
    }
}
